<?php
namespace app\api\middleware;

use app\common\library\ApiResponse;
use app\common\library\Jwt;
use think\Cache;
use think\Config;

/**
 * JWT 验签 + 黑名单校验中间件
 * 依据 spec2.md 第八章 8.2 节：
 * - 解析 Authorization Header（Bearer xxx）
 * - 调用 Jwt::verify 验签，过期返回 1020，无效返回 1005
 * - 校验 access_token 黑名单（token_blacklist:access:{token}），命中返回 1022
 * - 注入 jwtPayload / jwtToken 供后续 DeviceCheckMiddleware 使用
 * - 白名单接口（login/register/public_key/refresh_token）跳过 token 校验
 */
class TokenMiddleware
{
    public function handle($request, \Closure $next)
    {
        $path = $request->path();
        $whitelist = Config::get('encryption.whitelist', []);
        if (in_array($path, $whitelist)) {
            return $next($request);
        }

        $auth = $request->header('Authorization', '');
        if (!preg_match('/^Bearer\s+(.+)$/i', $auth, $matches)) {
            return ApiResponse::error(1005, '未登录或 Token 缺失', null, 401);
        }
        $token = $matches[1];

        try {
            $payload = Jwt::verify($token);
        } catch (\Firebase\JWT\ExpiredException $e) {
            return ApiResponse::error(1020, 'access_token 已过期', null, 401);
        } catch (\Exception $e) {
            return ApiResponse::error(1005, 'Token 无效：' . $e->getMessage(), null, 401);
        }

        // 黑名单校验
        if (Cache::store('redis')->has('token_blacklist:access:' . $token)) {
            return ApiResponse::error(1022, 'Token 已被注销', null, 401);
        }

        $request->jwtPayload = $payload;
        $request->jwtToken = $token;
        return $next($request);
    }
}
