<?php
// RSA + AES 混合加密配置
// 详见 spec2.md 8.1 / 10.3 节
return [
    // RSA 私钥（PEM 格式，从环境变量或文件加载，绝不提交到代码仓库）
    'private_key' => env('ENCRYPTION_PRIVATE_KEY', ''),
    // RSA 公钥
    'public_key' => env('ENCRYPTION_PUBLIC_KEY', ''),
    // 当前密钥 ID（用于轮换）
    'key_id' => 'key_' . date('Ymd'),
    // 密钥过期时间（秒级时间戳，30~90 天轮换）
    'expire_time' => time() + 86400 * 90,
    // 加密白名单接口（不加密的接口路径，相对 /api/）
    'whitelist' => [
        'api/common/public_key',
        'api/user/login',
        'api/user/register',
        'api/user/refresh_token',
        'api/base_station_4g/import',
        'api/base_station_5g/import',
        'api/base_station_4g/export_template',
        'api/base_station_5g/export_template',
    ],
    // timestamp 允许误差范围（秒）
    'timestamp_tolerance' => 300,
    // nonce 缓存时长（秒）
    'nonce_ttl' => 600,
];
