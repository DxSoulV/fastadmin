<?php

namespace app\api\controller;

use app\common\controller\Api;
use app\common\library\ApiResponse;
use app\common\library\Ems;
use app\common\library\Jwt;
use app\common\library\OperationLogTrait;
use app\common\library\Sms;
use app\common\library\VipPolicy;
use app\common\model\User as UserModel;
use fast\Random;
use think\Cache;
use think\Config;
use think\Db;
use think\Validate;

/**
 * 会员接口
 * 依据 spec2.md 4.1 / 4.1.1 / 8.2 / 8.3 节扩展：
 * - 登录/注册支持 device_id 校验与自动绑定
 * - 双 Token 机制（access_token + refresh_token）
 * - 用户中心：profile/profileUpdate/bindDevice/unbindDevice/vipStatus/changePassword
 */
class User extends Api
{
    use OperationLogTrait;

    protected $noNeedLogin = ['login', 'mobilelogin', 'register', 'resetpwd', 'changeemail', 'changemobile', 'third', 'refreshToken'];
    protected $noNeedRight = '*';

    public function _initialize()
    {
        parent::_initialize();

        if (!Config::get('fastadmin.usercenter')) {
            $this->error(__('User center already closed'));
        }

    }

    /**
     * 会员中心
     */
    public function index()
    {
        $this->success('', ['welcome' => $this->auth->nickname]);
    }

    /**
     * 会员登录
     *
     * @ApiMethod (POST)
     * @ApiParams (name="username", type="string", required=true, description="账号（用户名/邮箱/手机号）")
     * @ApiParams (name="password", type="string", required=true, description="密码")
     * @ApiParams (name="device_id", type="string", required=true, description="设备 ID（16 位大写 HEX）")
     * @ApiParams (name="device_model", type="string", required=false, description="设备型号")
     */
    public function login()
    {
        $account = $this->request->post('username') ?: $this->request->post('account');
        $password = $this->request->post('password');
        $deviceId = $this->request->post('device_id');
        $deviceModel = $this->request->post('device_model');

        if (!$account || !$password) {
            return ApiResponse::error(1002, '账号或密码不能为空');
        }
        if (!$deviceId || !preg_match('/^[A-F0-9]{16}$/', $deviceId)) {
            return ApiResponse::error(1002, 'device_id 格式非法');
        }

        $ret = $this->auth->login($account, $password);
        if (!$ret) {
            return ApiResponse::error(1002, $this->auth->getError());
        }

        $user = $this->auth->getUser();
        $currentDeviceId = trim((string)$user->getData('device_id'));

        if ($currentDeviceId === '') {
            // 账号未绑定设备：登录成功后自动绑定
            $user->save([
                'device_id'       => $deviceId,
                'device_bindtime' => time(),
                'device_model'    => $deviceModel ?: '',
            ]);
            $this->request->userId = (int)$user->id;
            $this->request->deviceId = $deviceId;
            $this->recordAction('user', 'bind_device', (int)$user->id, '登录时自动绑定设备');
        } elseif ($currentDeviceId !== $deviceId) {
            // 账号已绑定其他设备
            return ApiResponse::error(1010, '账号已在其他设备登录，请先解绑');
        }

        $isVip = VipPolicy::isVip((int)$user->is_vip, (int)$user->vip_expiretime) ? 1 : 0;
        $accessToken = Jwt::issueAccessToken((int)$user->id, $user->username, $isVip, $deviceId);
        $refreshToken = Jwt::issueRefreshToken((int)$user->id, $user->username, $isVip, $deviceId);

        $this->request->userId = (int)$user->id;
        $this->request->deviceId = $deviceId;
        $this->recordAction('auth', 'login', (int)$user->id, '用户登录');

        return ApiResponse::success([
            'access_token'   => $accessToken['token'],
            'refresh_token'  => $refreshToken['token'],
            'expires_in'     => $accessToken['expires_in'],
            'userId'         => (int)$user->id,
            'username'       => $user->username,
            'nickname'       => $user->nickname,
            'isVip'          => $isVip,
            'vipExpiretime'  => (int)$user->vip_expiretime,
            'deviceId'       => $deviceId,
        ]);
    }

    /**
     * 手机验证码登录
     *
     * @ApiMethod (POST)
     * @ApiParams (name="mobile", type="string", required=true, description="手机号")
     * @ApiParams (name="captcha", type="string", required=true, description="验证码")
     */
    public function mobilelogin()
    {
        $mobile = $this->request->post('mobile');
        $captcha = $this->request->post('captcha');
        if (!$mobile || !$captcha) {
            $this->error(__('Invalid parameters'));
        }
        if (!Validate::regex($mobile, "^1\d{10}$")) {
            $this->error(__('Mobile is incorrect'));
        }
        if (!Sms::check($mobile, $captcha, 'mobilelogin')) {
            $this->error(__('Captcha is incorrect'));
        }
        $user = \app\common\model\User::getByMobile($mobile);
        if ($user) {
            if ($user->status != 'normal') {
                $this->error(__('Account is locked'));
            }
            //如果已经有账号则直接登录
            $ret = $this->auth->direct($user->id);
        } else {
            $ret = $this->auth->register($mobile, Random::alnum(), '', $mobile, []);
        }
        if ($ret) {
            Sms::flush($mobile, 'mobilelogin');
            $data = ['userinfo' => $this->auth->getUserinfo()];
            $this->success(__('Logged in successful'), $data);
        } else {
            $this->error($this->auth->getError());
        }
    }

    /**
     * 注册会员
     * 支持仅 username + password + nickname 注册（mobile/code 改为可选）
     *
     * @ApiMethod (POST)
     * @ApiParams (name="username", type="string", required=true, description="用户名")
     * @ApiParams (name="password", type="string", required=true, description="密码")
     * @ApiParams (name="nickname", type="string", required=false, description="昵称")
     * @ApiParams (name="email", type="string", required=false, description="邮箱")
     * @ApiParams (name="mobile", type="string", required=false, description="手机号")
     * @ApiParams (name="code", type="string", required=false, description="验证码（mobile 不为空时必填）")
     * @ApiParams (name="device_id", type="string", required=false, description="设备 ID")
     * @ApiParams (name="device_model", type="string", required=false, description="设备型号")
     */
    public function register()
    {
        $username = $this->request->post('username');
        $password = $this->request->post('password');
        $nickname = $this->request->post('nickname');
        $email = $this->request->post('email');
        $mobile = $this->request->post('mobile');
        $code = $this->request->post('code');
        $deviceId = $this->request->post('device_id');
        $deviceModel = $this->request->post('device_model');

        if (!$username || !$password) {
            return ApiResponse::error(1002, '用户名或密码不能为空');
        }
        if ($email && !Validate::is($email, "email")) {
            return ApiResponse::error(1002, '邮箱格式不正确');
        }
        if ($mobile && !Validate::regex($mobile, "^1\d{10}$")) {
            return ApiResponse::error(1002, '手机号格式不正确');
        }
        // mobile/code 改为可选：仅当传入 mobile 时才校验验证码
        if ($mobile) {
            if (!$code || !Sms::check($mobile, $code, 'register')) {
                return ApiResponse::error(1002, '验证码不正确');
            }
        }

        $extend = [];
        if ($nickname) {
            $extend['nickname'] = $nickname;
        }
        $ret = $this->auth->register($username, $password, $email ?: '', $mobile ?: '', $extend);
        if (!$ret) {
            return ApiResponse::error(1002, $this->auth->getError());
        }

        $user = $this->auth->getUser();
        // 注册成功后默认 isVip=0（数据库默认值），自动绑定设备（若提供）
        $boundDeviceId = '';
        if ($deviceId && preg_match('/^[A-F0-9]{16}$/', $deviceId)) {
            $user->save([
                'device_id'       => $deviceId,
                'device_bindtime' => time(),
                'device_model'    => $deviceModel ?: '',
            ]);
            $boundDeviceId = $deviceId;
            $this->request->userId = (int)$user->id;
            $this->request->deviceId = $deviceId;
            $this->recordAction('user', 'bind_device', (int)$user->id, '注册时自动绑定设备');
        }

        $isVip = 0;
        $accessToken = Jwt::issueAccessToken((int)$user->id, $user->username, $isVip, $boundDeviceId);
        $refreshToken = Jwt::issueRefreshToken((int)$user->id, $user->username, $isVip, $boundDeviceId);

        $this->request->userId = (int)$user->id;
        $this->request->deviceId = $boundDeviceId;
        $this->recordAction('auth', 'register', (int)$user->id, '用户注册');

        return ApiResponse::success([
            'access_token'   => $accessToken['token'],
            'refresh_token'  => $refreshToken['token'],
            'expires_in'     => $accessToken['expires_in'],
            'userId'         => (int)$user->id,
            'username'       => $user->username,
            'nickname'       => $user->nickname,
            'isVip'          => $isVip,
            'vipExpiretime'  => (int)$user->vip_expiretime,
            'deviceId'       => $boundDeviceId,
        ]);
    }

    /**
     * 退出登录
     * 依据 spec2.md 8.2.5 节：将 access_token 和 refresh_token 均加入黑名单
     * @ApiMethod (POST)
     * @ApiParams (name="refresh_token", type="string", required=false, description="refresh_token（可选，加入黑名单）")
     */
    public function logout()
    {
        if (!$this->request->isPost()) {
            return ApiResponse::error(1002, '请求方式错误');
        }

        // 从 Authorization Header 获取 access_token（已由 TokenMiddleware 注入到 $request->jwtToken）
        $accessToken = $this->request->jwtToken ?? '';
        $accessPayload = $this->request->jwtPayload ?? [];
        if ($accessToken && isset($accessPayload['exp'])) {
            $ttl = (int)$accessPayload['exp'] - time();
            if ($ttl > 0) {
                Jwt::addToBlacklist($accessToken, Jwt::TYPE_ACCESS, $ttl);
            }
        }

        // 从请求体获取 refresh_token 并加入黑名单
        $refreshToken = $this->request->post('refresh_token');
        if ($refreshToken) {
            try {
                $refreshPayload = Jwt::verify($refreshToken);
                $ttl = (int)($refreshPayload['exp'] ?? time()) - time();
                if ($ttl > 0) {
                    Jwt::addToBlacklist($refreshToken, Jwt::TYPE_REFRESH, $ttl);
                }
            } catch (\Exception $e) {
                // refresh_token 可能已过期或无效，忽略
            }
        }

        $userId = (int)($this->request->userId ?? ($accessPayload['user_id'] ?? 0));
        $this->recordAction('auth', 'logout', $userId > 0 ? $userId : null, '用户登出');

        $this->auth->logout();

        return ApiResponse::success(null, '登出成功');
    }

    /**
     * 获取用户信息
     * 依据 spec2.md 4.1.1 节
     * @ApiMethod (GET)
     */
    public function profile()
    {
        $user = $this->auth->getUser();
        return ApiResponse::success([
            'userId'         => (int)$user->id,
            'username'       => $user->username,
            'nickname'       => $user->nickname,
            'avatar'         => $user->avatar,
            'mobile'         => $user->mobile ?: '',
            'email'          => $user->email ?: '',
            'isVip'          => (int)$user->is_vip,
            'vipExpiretime'  => (int)$user->vip_expiretime,
            'deviceId'       => $user->device_id ?: '',
            'deviceModel'    => $user->device_model ?: '',
            'deviceBindtime' => (int)$user->getData('device_bindtime'),
            'createtime'     => (int)$user->createtime,
            'logintime'      => (int)$user->logintime,
            'joinip'         => $user->joinip ?: '',
        ]);
    }

    /**
     * 修改个人资料
     * 依据 spec2.md 4.1.1 节，支持修改 nickname/avatar/email
     * @ApiMethod (POST)
     * @ApiParams (name="nickname", type="string", required=false, description="昵称")
     * @ApiParams (name="avatar", type="string", required=false, description="头像地址")
     * @ApiParams (name="email", type="string", required=false, description="邮箱")
     */
    public function profileUpdate()
    {
        $user = $this->auth->getUser();
        $nickname = $this->request->post('nickname');
        $avatar = $this->request->post('avatar', '', 'trim,strip_tags,htmlspecialchars');
        $email = $this->request->post('email');

        $update = [];
        if ($nickname) {
            $exists = UserModel::where('nickname', $nickname)->where('id', '<>', $user->id)->find();
            if ($exists) {
                return ApiResponse::error(1003, '昵称已存在');
            }
            $update['nickname'] = $nickname;
        }
        if ($email) {
            if (!Validate::is($email, 'email')) {
                return ApiResponse::error(1002, '邮箱格式不正确');
            }
            $exists = UserModel::where('email', $email)->where('id', '<>', $user->id)->find();
            if ($exists) {
                return ApiResponse::error(1003, '邮箱已存在');
            }
            $update['email'] = $email;
        }
        if ($avatar) {
            $update['avatar'] = $avatar;
        }

        if ($update) {
            $user->save($update);
            $this->recordAction('user', 'update', (int)$user->id, '修改个人资料');
        }

        return ApiResponse::success(null, '修改成功');
    }

    /**
     * 绑定设备
     * 依据 spec2.md 4.1.1 节
     * @ApiMethod (POST)
     * @ApiParams (name="device_id", type="string", required=true, description="设备 ID（16 位大写 HEX）")
     * @ApiParams (name="device_model", type="string", required=false, description="设备型号")
     */
    public function bindDevice()
    {
        $user = $this->auth->getUser();
        $deviceId = $this->request->post('device_id');
        $deviceModel = $this->request->post('device_model');

        if (!$deviceId || !preg_match('/^[A-F0-9]{16}$/', $deviceId)) {
            return ApiResponse::error(1002, 'device_id 格式非法');
        }

        $currentDeviceId = trim((string)$user->getData('device_id'));

        if ($currentDeviceId === $deviceId) {
            // 幂等返回成功，不更新 bindtime
            return ApiResponse::success([
                'deviceId'       => $currentDeviceId,
                'deviceBindtime' => (int)$user->getData('device_bindtime'),
            ], '设备绑定成功');
        }

        if ($currentDeviceId !== '') {
            // 已绑定其他设备
            return ApiResponse::error(1010, '账号已在其他设备登录，请先解绑');
        }

        // 未绑定，写入
        $bindtime = time();
        $user->save([
            'device_id'       => $deviceId,
            'device_bindtime' => $bindtime,
            'device_model'    => $deviceModel ?: '',
        ]);

        $this->recordAction('user', 'bind_device', (int)$user->id, '主动绑定设备');

        return ApiResponse::success([
            'deviceId'       => $deviceId,
            'deviceBindtime' => $bindtime,
        ], '设备绑定成功');
    }

    /**
     * 解绑设备
     * 依据 spec2.md 4.1.1 节：清空 device_id/device_model/device_bindtime，并将当前 access_token 加入黑名单
     * @ApiMethod (POST)
     * @ApiParams (name="device_id", type="string", required=true, description="设备 ID")
     */
    public function unbindDevice()
    {
        $user = $this->auth->getUser();
        $deviceId = $this->request->post('device_id');

        if (!$deviceId) {
            return ApiResponse::error(1002, 'device_id 不能为空');
        }

        $currentDeviceId = trim((string)$user->getData('device_id'));
        if ($currentDeviceId === '' || $currentDeviceId !== $deviceId) {
            return ApiResponse::error(1002, '设备 ID 与当前绑定不一致');
        }

        // 清空设备绑定字段
        $user->save([
            'device_id'       => '',
            'device_model'    => '',
            'device_bindtime' => 0,
        ]);

        // 将当前 access_token 加入黑名单（强制重新登录）
        $accessToken = $this->request->jwtToken ?? '';
        $payload = $this->request->jwtPayload ?? [];
        if ($accessToken && isset($payload['exp'])) {
            $ttl = (int)$payload['exp'] - time();
            if ($ttl > 0) {
                Jwt::addToBlacklist($accessToken, Jwt::TYPE_ACCESS, $ttl);
            }
        }

        $this->recordAction('user', 'unbind_device', (int)$user->id, '主动解绑设备');

        return ApiResponse::success(null, '设备解绑成功');
    }

    /**
     * 查询 VIP 状态
     * 依据 spec2.md 4.1.1 节
     * @ApiMethod (GET)
     */
    public function vipStatus()
    {
        $user = $this->auth->getUser();
        $isVip = VipPolicy::isVip((int)$user->is_vip, (int)$user->vip_expiretime);
        return ApiResponse::success([
            'isVip'           => $isVip ? 1 : 0,
            'vipExpiretime'   => (int)$user->vip_expiretime,
            'daysRemaining'   => VipPolicy::daysRemaining((int)$user->vip_expiretime),
            'radiusLimit'     => VipPolicy::getRadiusMax($isVip),
            'perPageLimit'    => VipPolicy::getPerPageMax($isVip),
            'dailyQueryLimit' => VipPolicy::getDailyQueryLimit($isVip),
        ]);
    }

    /**
     * 修改密码
     * 依据 spec2.md 4.1.1 节：修改成功后调用 Jwt::kickUser 强制所有 token 失效
     * @ApiMethod (POST)
     * @ApiParams (name="old_password", type="string", required=true, description="原密码")
     * @ApiParams (name="new_password", type="string", required=true, description="新密码")
     */
    public function changePassword()
    {
        $oldPassword = $this->request->post('old_password');
        $newPassword = $this->request->post('new_password');

        if (!$oldPassword || !$newPassword) {
            return ApiResponse::error(1002, '原密码或新密码不能为空');
        }

        $ret = $this->auth->changepwd($newPassword, $oldPassword);
        if (!$ret) {
            return ApiResponse::error(1002, $this->auth->getError());
        }

        $userId = (int)$this->auth->id;
        // 强制所有 token 失效（access_token + refresh_token）
        Jwt::kickUser($userId);

        $this->recordAction('user', 'change_password', $userId, '修改密码');

        return ApiResponse::success(null, '密码修改成功');
    }

    /**
     * 刷新 Token
     * 依据 spec2.md 8.2.3 节：滚动刷新，旧 refresh_token 加入黑名单
     * @ApiMethod (POST)
     * @ApiParams (name="refresh_token", type="string", required=true, description="refresh_token")
     * @ApiParams (name="device_id", type="string", required=true, description="设备 ID")
     */
    public function refreshToken()
    {
        $refreshToken = $this->request->post('refresh_token');
        $deviceId = $this->request->post('device_id');

        if (!$refreshToken) {
            return ApiResponse::error(1002, 'refresh_token 不能为空');
        }
        if (!$deviceId || !preg_match('/^[A-F0-9]{16}$/', $deviceId)) {
            return ApiResponse::error(1002, 'device_id 格式非法');
        }

        // 验签
        try {
            $payload = Jwt::verify($refreshToken);
        } catch (\Firebase\JWT\ExpiredException $e) {
            return ApiResponse::error(1021, 'refresh_token 已过期');
        } catch (\Exception $e) {
            return ApiResponse::error(1005, 'refresh_token 无效');
        }

        // 校验 token 类型
        if (!isset($payload['type']) || $payload['type'] !== Jwt::TYPE_REFRESH) {
            return ApiResponse::error(1005, 'Token 类型错误');
        }

        // 校验 refresh_token 是否在黑名单
        if (Jwt::isBlacklisted($refreshToken, Jwt::TYPE_REFRESH)) {
            return ApiResponse::error(1022, 'Token 已被注销');
        }

        $userId = (int)($payload['user_id'] ?? 0);
        if ($userId <= 0) {
            return ApiResponse::error(1005, 'Token 信息不完整');
        }

        // 查询 fa_user 表中绑定的 device_id 进行比对
        $user = UserModel::get($userId);
        if (!$user || $user->status !== 'normal') {
            return ApiResponse::error(1005, '用户不存在或已禁用');
        }

        $currentDeviceId = trim((string)$user->getData('device_id'));
        if ($currentDeviceId !== $deviceId) {
            // device_id 不一致：疑似 token 被盗用，将 refresh_token 加入黑名单
            $ttl = (int)($payload['exp'] ?? time()) - time();
            if ($ttl > 0) {
                Jwt::addToBlacklist($refreshToken, Jwt::TYPE_REFRESH, $ttl);
            }
            return ApiResponse::error(1026, '设备 ID 不一致，疑似 token 被盗用，请重新登录');
        }

        // 将旧 refresh_token 加入黑名单（滚动刷新，refresh_token 只能使用一次）
        $ttl = (int)($payload['exp'] ?? time()) - time();
        if ($ttl > 0) {
            Jwt::addToBlacklist($refreshToken, Jwt::TYPE_REFRESH, $ttl);
        }

        // 签发新双 Token
        $isVip = VipPolicy::isVip((int)$user->is_vip, (int)$user->vip_expiretime) ? 1 : 0;
        $newAccessToken = Jwt::issueAccessToken((int)$user->id, $user->username, $isVip, $deviceId);
        $newRefreshToken = Jwt::issueRefreshToken((int)$user->id, $user->username, $isVip, $deviceId);

        // 写操作日志（refreshToken 路由免登录，需手动注入 userId/deviceId）
        $this->request->userId = $userId;
        $this->request->deviceId = $deviceId;
        $this->recordAction('auth', 'refresh_token', $userId, '刷新 token');

        return ApiResponse::success([
            'access_token'  => $newAccessToken['token'],
            'refresh_token' => $newRefreshToken['token'],
            'expires_in'    => $newAccessToken['expires_in'],
        ]);
    }

    /**
     * 修改邮箱
     *
     * @ApiMethod (POST)
     * @ApiParams (name="email", type="string", required=true, description="邮箱")
     * @ApiParams (name="captcha", type="string", required=true, description="验证码")
     */
    public function changeemail()
    {
        $user = $this->auth->getUser();
        $email = $this->request->post('email');
        $captcha = $this->request->post('captcha');
        if (!$email || !$captcha) {
            $this->error(__('Invalid parameters'));
        }
        if (!Validate::is($email, "email")) {
            $this->error(__('Email is incorrect'));
        }
        if (\app\common\model\User::where('email', $email)->where('id', '<>', $user->id)->find()) {
            $this->error(__('Email already exists'));
        }
        $result = Ems::check($email, $captcha, 'changeemail');
        if (!$result) {
            $this->error(__('Captcha is incorrect'));
        }
        $verification = $user->verification;
        $verification->email = 1;
        $user->verification = $verification;
        $user->email = $email;
        $user->save();

        Ems::flush($email, 'changeemail');
        $this->success();
    }

    /**
     * 修改手机号
     *
     * @ApiMethod (POST)
     * @ApiParams (name="mobile", type="string", required=true, description="手机号")
     * @ApiParams (name="captcha", type="string", required=true, description="验证码")
     */
    public function changemobile()
    {
        $user = $this->auth->getUser();
        $mobile = $this->request->post('mobile');
        $captcha = $this->request->post('captcha');
        if (!$mobile || !$captcha) {
            $this->error(__('Invalid parameters'));
        }
        if (!Validate::regex($mobile, "^1\d{10}$")) {
            $this->error(__('Mobile is incorrect'));
        }
        if (\app\common\model\User::where('mobile', $mobile)->where('id', '<>', $user->id)->find()) {
            $this->error(__('Mobile already exists'));
        }
        $result = Sms::check($mobile, $captcha, 'changemobile');
        if (!$result) {
            $this->error(__('Captcha is incorrect'));
        }
        $verification = $user->verification;
        $verification->mobile = 1;
        $user->verification = $verification;
        $user->mobile = $mobile;
        $user->save();

        Sms::flush($mobile, 'changemobile');
        $this->success();
    }

    /**
     * 第三方登录
     *
     * @ApiMethod (POST)
     * @ApiParams (name="platform", type="string", required=true, description="平台名称")
     * @ApiParams (name="code", type="string", required=true, description="Code码")
     */
    public function third()
    {
        $url = url('user/index');
        $platform = $this->request->post("platform");
        $code = $this->request->post("code");
        $config = get_addon_config('third');
        if (!$config || !isset($config[$platform])) {
            $this->error(__('Invalid parameters'));
        }
        $app = new \addons\third\library\Application($config);
        //通过code换access_token和绑定会员
        $result = $app->{$platform}->getUserInfo(['code' => $code]);
        if ($result) {
            $loginret = \addons\third\library\Service::connect($platform, $result);
            if ($loginret) {
                $data = [
                    'userinfo'  => $this->auth->getUserinfo(),
                    'thirdinfo' => $result
                ];
                $this->success(__('Logged in successful'), $data);
            }
        }
        $this->error(__('Operation failed'), $url);
    }

    /**
     * 重置密码
     *
     * @ApiMethod (POST)
     * @ApiParams (name="mobile", type="string", required=true, description="手机号")
     * @ApiParams (name="newpassword", type="string", required=true, description="新密码")
     * @ApiParams (name="captcha", type="string", required=true, description="验证码")
     */
    public function resetpwd()
    {
        $type = $this->request->post("type", "mobile");
        $mobile = $this->request->post("mobile");
        $email = $this->request->post("email");
        $newpassword = $this->request->post("newpassword");
        $captcha = $this->request->post("captcha");
        if (!$newpassword || !$captcha) {
            $this->error(__('Invalid parameters'));
        }
        //验证Token
        if (!Validate::make()->check(['newpassword' => $newpassword], ['newpassword' => 'require|regex:\S{6,30}'])) {
            $this->error(__('Password must be 6 to 30 characters'));
        }
        if ($type == 'mobile') {
            if (!Validate::regex($mobile, "^1\d{10}$")) {
                $this->error(__('Mobile is incorrect'));
            }
            $user = \app\common\model\User::getByMobile($mobile);
            if (!$user) {
                $this->error(__('User not found'));
            }
            $ret = Sms::check($mobile, $captcha, 'resetpwd');
            if (!$ret) {
                $this->error(__('Captcha is incorrect'));
            }
            Sms::flush($mobile, 'resetpwd');
        } else {
            if (!Validate::is($email, "email")) {
                $this->error(__('Email is incorrect'));
            }
            $user = \app\common\model\User::getByEmail($email);
            if (!$user) {
                $this->error(__('User not found'));
            }
            $ret = Ems::check($email, $captcha, 'resetpwd');
            if (!$ret) {
                $this->error(__('Captcha is incorrect'));
            }
            Ems::flush($email, 'resetpwd');
        }
        //模拟一次登录
        $this->auth->direct($user->id);
        $ret = $this->auth->changepwd($newpassword, '', true);
        if ($ret) {
            $this->success(__('Reset password successful'));
        } else {
            $this->error($this->auth->getError());
        }
    }
}
