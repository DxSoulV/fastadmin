<?php

namespace app\api\model;

use app\common\library\helper;
use think\Cache;
use app\common\exception\BaseException;
use app\common\library\RedisKey;
use app\common\model\Users as UserModel;
use app\common\model\Wxapp as WxappModel;

/**
 * 用户模型类
 * Class Users
 * @package app\api\model
 */
class Users extends UserModel
{
    private $token;

    /**
     * 隐藏字段
     * @var array
     */
    protected $hidden = [
        'open_id',
        'deletetime',
        'create_time',
        'update_time'
    ];

    /**
     * 是否为企业员工
     * @param $user_id
     * @return bool
     * @throws \think\exception\DbException
     */
    public static function isStaffUser($user_id)
    {
        $user = self::detail($user_id);
        return !!$user && !$user['is_delete'] && $user['is_staff'];
    }

    /**
     * 获取用户信息
     * @param $token
     * @return null|static
     * @throws \think\exception\DbException
     */
    public static function getUser($token)
    {
        $user_id = Cache::get($token);
//        $openId = "";
//        if($cache) $openId = Cache::get($token)['openid'];
//        return self::detail(['open_id' => $openId], ['address', 'addressDefault', 'grade']);
        return self::detail($user_id);
    }

    /**
     * 用户cloud登录
     * @param array $post
     * @return string
     * @throws BaseException
     * @throws \think\Exception
     */
    public function login($post)
    {
        $user_id = $this->register($post);
        // 生成token (session3rd)
        $this->token = $this->token($post['open_id']);
        // 记录缓存, 7天
        Cache::set($this->token, $user_id, 86400 * 7);
        return $user_id;
    }

    /**
     * 更新用户信息
     * @param array $post
     * @return int|true
     * @throws \think\Exception
     */
    public function userinfo($data)
    {
        // 查询用户是否已存在
        $user = self::getUser($data['token']);
        $model = $user ?: $this;
        try {
            // 保存/更新用户记录
            unset($data['token']);
            $result = $model->allowField(true)->save($data);
            if ($result === false) {
                throw new BaseException(['msg' => '更新用户信息失败']);
            }
        } catch (\Exception $e) {
            throw new BaseException(['msg' => $e->getMessage()]);
        }
        return $model;
    }

    /**
     * 获取token
     * @return mixed
     */
    public function getToken()
    {
        return $this->token;
    }

    /**
     * 资金冻结
     * @param $money
     * @return false|int
     */
    public function freezeBalance($money)
    {
        return $this->save([
            'balance' => helper::bcsub($this['balance'], $money),
            'freeze_balance' => helper::bcadd($this['freeze_balance'], $money)
        ]);
    }

    /**
     * 提现成功累计
     * @param $money
     * @return false|int
     */
    public function settleBalance($money)
    {
        return $this->save([
            'freeze_balance' => helper::bcsub($this['freeze_balance'], $money),
            'total_balance' => helper::bcadd($this['total_balance'], $money)
        ]);
    }

    /**
     * 资金冻结
     * @param $money
     * @return false|int
     */
    public function rollbackBalance($money)
    {
        return $this->save([
            'freeze_balance' => helper::bcsub($this['freeze_balance'], $money),
            'balance' => helper::bcadd($this['balance'], $money)
        ]);
    }

    /**
     * 生成用户认证的token
     * @param $openid
     * @return string
     */
    private function token($openid)
    {
        $wxapp_id = self::$wxapp_id;
        // 生成一个不会重复的随机字符串
        $guid = \getGuidV4();
        // 当前时间戳 (精确到毫秒)
        $timeStamp = microtime(true);
        // 自定义一个盐
        $salt = RedisKey::PROJECT_NAME_PREFIX;
        return md5("{$wxapp_id}_{$timeStamp}_{$openid}_{$guid}_{$salt}");
    }

    /**
     * 自动注册用户
     * @param $data
     * @throws \Exception
     * @throws \think\exception\DbException
     */
    private function register($data)
    {
        // 查询用户是否已存在
        $user = self::detail(['open_id' => $data['open_id']]);
        $model = $user ?: $this;
        try {
            $wxapp_id = WxappModel::getMappingWxappId(['app_id'=>$data['app_id']]);
            $wxapp_arr = WxappModel::getWxappCache($wxapp_id);
            // 保存/更新用户记录
            unset($data['app_id']);
            $result = $model->allowField(true)->save(array_merge($data, [
                'company_id' => $wxapp_arr['company_id']
            ]));
            if ($result === false) {
                throw new BaseException(['msg' => '用户注册失败']);
            }
        } catch (\Exception $e) {
            throw new BaseException(['msg' => $e->getMessage()]);
        }
        return $model['id'];
    }

    /**
     * 个人中心菜单列表
     * @return array
     */
    public function getMenus()
    {
        $menus = [
            'coupon' => [
                'name' => '会员中心',
                'url' => 'pages/coupon/coupon',
                'icon' => 'vip'
            ],
            'my_coupon' => [
                'name' => '优惠券',
                'url' => 'pages/user/coupon/coupon',
                'icon' => 'coupon'
            ],
            'dealer' => [
                'name' => '分销中心',
                'url' => 'pages/dealer/index/index',
                'icon' => 'branch-one'
            ],
            'address' => [
                'name' => '收货地址',
                'url' => 'pages/address/index',
                'icon' => 'local'
            ],
//            'sharing_order' => [
//                'name' => '拼团订单',
//                'url' => 'pages/sharing/order/index',
//                'icon' => 'pintuan'
//            ],
//            'my_bargain' => [
//                'name' => '我的砍价',
//                'url' => 'pages/bargain/index/index?tab=1',
//                'icon' => 'kanjia'
//            ],
//            'help' => [
//                'name' => '我的帮助',
//                'url' => 'pages/user/help/index',
//                'icon' => 'help'
//            ],
        ];
        // 判断分销功能是否开启
        if (DealerSettingModel::isOpen()) {
            $menus['dealer']['name'] = DealerSettingModel::getDealerTitle();
        } else {
            unset($menus['dealer']);
        }
        return $menus;
    }

}
