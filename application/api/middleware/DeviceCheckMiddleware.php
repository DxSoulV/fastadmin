<?php
namespace app\api\middleware;

use app\common\library\ApiResponse;
use think\Cache;
use think\Config;
use think\Db;

/**
 * 设备绑定全链路校验中间件
 * 依据 spec2.md 第八章 8.3 节：
 * - 跳过列表：login / register / public_key / refresh_token
 * - 从 jwtPayload 读取 device_id / user_id（由前置 TokenMiddleware 注入）
 * - device_id 格式校验 ^[A-F0-9]{16}$，不通过返回 1002
 * - 查询 fa_user 表当前 user_id 绑定的 device_id
 * - 用户不存在或 status != 'normal' 返回 1005
 * - 账号未绑定设备（device_id 为空）返回 1011
 * - device_id 不一致：将当前 token 加入黑名单（TTL = exp - time()），返回 1026
 * - 一致：注入 userId 与 deviceId，放行
 */
class DeviceCheckMiddleware
{
    public function handle($request, \Closure $next)
    {
        $path = $request->path();
        $whitelist = Config::get('encryption.whitelist', []);
        if (in_array($path, $whitelist)) {
            return $next($request);
        }

        // 1. 从 jwtPayload 读取（由前置 TokenMiddleware 注入）
        $payload = $request->jwtPayload;
        if (!isset($payload['device_id']) || !isset($payload['user_id'])) {
            return ApiResponse::error(1005, 'Token 信息不完整', null, 401);
        }

        // 2. 校验 device_id 格式
        $jwtDeviceId = $payload['device_id'];
        if (!preg_match('/^[A-F0-9]{16}$/', $jwtDeviceId)) {
            return ApiResponse::error(1002, 'device_id 格式非法', null, 401);
        }

        // 3. 查询 fa_user 表中当前用户绑定的 device_id
        $user = Db::name('user')
            ->where('id', $payload['user_id'])
            ->field('id, device_id, status')
            ->find();
        if (!$user || $user['status'] !== 'normal') {
            return ApiResponse::error(1005, '用户不存在或已禁用', null, 401);
        }

        // 4. 比对 device_id 一致性
        if (empty($user['device_id'])) {
            // 账号未绑定设备（异常情况，可能解绑后旧 token 仍在使用）
            return ApiResponse::error(1011, '设备未绑定，请重新登录', null, 401);
        }
        if ($user['device_id'] !== $jwtDeviceId) {
            // device_id 不一致：token 被盗用，或账号已在其他设备登录
            // 将当前 token 加入黑名单（TTL = exp - time()）
            $token = $request->jwtToken;
            $ttl = $payload['exp'] - time();
            if ($ttl > 0 && $token) {
                Cache::store('redis')->set('token_blacklist:access:' . $token, 1, $ttl);
            }
            return ApiResponse::error(1026, '设备 ID 不一致，疑似 token 被盗用，请重新登录', null, 401);
        }

        // 5. 注入 user_id / device_id 到 request，供业务层使用
        $request->userId = $payload['user_id'];
        $request->deviceId = $jwtDeviceId;

        return $next($request);
    }
}
