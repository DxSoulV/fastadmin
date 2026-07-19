<?php

namespace app\common\library;

use Firebase\JWT\JWT as FirebaseJWT;
use Firebase\JWT\Key;
use Firebase\JWT\ExpiredException;
use think\Cache;
use think\Config;

/**
 * JWT 双 Token 工具类
 * 依据 spec2.md 4.1 / 8.2 节实现：
 * - access_token（2 小时有效期，Header: Authorization 携带）
 * - refresh_token（30 天有效期，滚动刷新）
 * - Redis 黑名单（登出 / 滚动刷新 / 强制下线）
 */
class Jwt
{
    // Token 类型
    const TYPE_ACCESS = 'access';
    const TYPE_REFRESH = 'refresh';

    /**
     * 签发 access_token（2 小时有效期）
     * @param int $userId 用户 ID
     * @param string $username 用户名
     * @param int $isVip 是否 VIP（0/1）
     * @param string $deviceId 设备 ID
     * @return array ['token' => xxx, 'expires_in' => 7200, 'exp' => 时间戳]
     */
    public static function issueAccessToken(int $userId, string $username, int $isVip, string $deviceId): array
    {
        $ttl = Config::get('jwt.access_token_ttl', 7200);
        $exp = time() + $ttl;
        $payload = [
            'user_id'   => $userId,
            'username'  => $username,
            'is_vip'    => $isVip,
            'device_id' => $deviceId,
            'type'      => self::TYPE_ACCESS,
            'iat'       => time(),
            'exp'       => $exp,
        ];
        $token = FirebaseJWT::encode($payload, self::getSecret(), self::getAlg());
        return ['token' => $token, 'expires_in' => $ttl, 'exp' => $exp];
    }

    /**
     * 签发 refresh_token（30 天有效期）
     * @param int $userId 用户 ID
     * @param string $username 用户名
     * @param int $isVip 是否 VIP（0/1）
     * @param string $deviceId 设备 ID
     * @return array ['token' => xxx, 'expires_in' => 2592000, 'exp' => 时间戳]
     */
    public static function issueRefreshToken(int $userId, string $username, int $isVip, string $deviceId): array
    {
        $ttl = Config::get('jwt.refresh_token_ttl', 2592000);
        $exp = time() + $ttl;
        $payload = [
            'user_id'   => $userId,
            'username'  => $username,
            'is_vip'    => $isVip,
            'device_id' => $deviceId,
            'type'      => self::TYPE_REFRESH,
            'iat'       => time(),
            'exp'       => $exp,
        ];
        $token = FirebaseJWT::encode($payload, self::getSecret(), self::getAlg());
        return ['token' => $token, 'expires_in' => $ttl, 'exp' => $exp];
    }

    /**
     * 验证 token（验签 + 过期校验）
     * @param string $token JWT 字符串
     * @return array payload
     * @throws ExpiredException token 过期
     * @throws \Exception 其他错误（验签失败 / 格式错误等）
     */
    public static function verify(string $token): array
    {
        $leeway = Config::get('jwt.leeway', 300);
        FirebaseJWT::$leeway = $leeway;
        $payload = FirebaseJWT::decode($token, new Key(self::getSecret(), self::getAlg()));
        return (array)$payload;
    }

    /**
     * 加入黑名单
     * @param string $token JWT 字符串
     * @param string $type self::TYPE_ACCESS 或 self::TYPE_REFRESH
     * @param int $ttl 黑名单 TTL（秒），最小为 1
     */
    public static function addToBlacklist(string $token, string $type, int $ttl): void
    {
        $prefix = Config::get('jwt.blacklist_prefix.' . $type, "token_blacklist:{$type}:");
        Cache::store('redis')->set($prefix . $token, 1, max(1, $ttl));
    }

    /**
     * 判断 token 是否在黑名单中
     * @param string $token JWT 字符串
     * @param string $type self::TYPE_ACCESS 或 self::TYPE_REFRESH
     * @return bool
     */
    public static function isBlacklisted(string $token, string $type): bool
    {
        $prefix = Config::get('jwt.blacklist_prefix.' . $type, "token_blacklist:{$type}:");
        return Cache::store('redis')->has($prefix . $token);
    }

    /**
     * 强制用户所有 token 失效（修改密码 / 设备切换）
     * 通过写入 user_token_kick:{user_id} = 当前时间戳，使所有 iat < 该时间戳的 token 失效
     * @param int $userId 用户 ID
     */
    public static function kickUser(int $userId): void
    {
        $key = Config::get('jwt.blacklist_prefix.user_kick', 'user_token_kick:') . $userId;
        Cache::store('redis')->set($key, time(), Config::get('jwt.refresh_token_ttl', 2592000));
    }

    /**
     * 判断用户是否被强制下线
     * @param int $userId 用户 ID
     * @param int $tokenIat 待校验 token 的签发时间（iat）
     * @return bool true 表示该 token 在强制下线时间之前签发，应当拒绝
     */
    public static function isUserKicked(int $userId, int $tokenIat): bool
    {
        $key = Config::get('jwt.blacklist_prefix.user_kick', 'user_token_kick:') . $userId;
        $kickTime = Cache::store('redis')->get($key);
        return $kickTime !== null && $tokenIat < (int)$kickTime;
    }

    /**
     * 获取 JWT 签名密钥
     * @return string
     */
    private static function getSecret(): string
    {
        return Config::get('jwt.secret', 'change-me-in-production');
    }

    /**
     * 获取 JWT 签名算法
     * @return string
     */
    private static function getAlg(): string
    {
        return Config::get('jwt.alg', 'HS256');
    }
}
