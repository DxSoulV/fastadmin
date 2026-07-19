<?php
// think-queue 队列配置（Redis 驱动）
// 详见 spec2.md 6.5.4 节
// 队列名：station_import（4G/5G 共用，在控制器推送任务时指定）
return [
    'connector' => 'redis',   // Redis 驱动
    'host'      => '127.0.0.1', // Redis 主机 IP
    'port'      => 6379,        // Redis 端口
    'password'  => '',          // Redis 密码
    'select'    => 1,           // 使用 Redis DB 1，与缓存隔离
    'expire'    => 60,          // 任务过期时间（秒），防止死锁
    'default'   => 'default',   // 默认队列名（实际使用 station_import）
];
