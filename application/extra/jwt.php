<?php
// JWT 双 Token 配置（access_token + refresh_token）
// 详见 spec2.md 8.2 / 10.3 节
return [
    // access_token 有效期（秒，2 小时）
    'access_token_ttl' => 7200,
    // refresh_token 有效期（秒，30 天）
    'refresh_token_ttl' => 2592000,
    // 过期前可提前刷新的时间（秒）
    'leeway' => 300,
    // JWT 签名密钥（生产环境必须通过环境变量覆盖）
    'secret' => env('JWT_SECRET', 'change-me-in-production-' . php_uname()),
    // JWT 算法
    'alg' => 'HS256',
    // Token 黑名单 Redis key 前缀
    'blacklist_prefix' => [
        'access'    => 'token_blacklist:access:',
        'refresh'   => 'token_blacklist:refresh:',
        'user_kick' => 'user_token_kick:',
    ],
];
