<?php

namespace app\common\library;

use think\Cache;

/**
 * Redis 缓存封装
 * 依据 spec2.md 4.2.3 / 4.2.4 / 4.3 节：
 * - by_cell 高频查询缓存（key: {type}_cell:{identifier}，24 小时）
 * - 缓存穿透保护（DB 无结果时写入 'null' 标记，5 分钟）
 * - 每日查询次数计数（普通用户 1000 次/日，VIP 无限）
 * - 批量上传接口限流（60 次/分钟）
 * - 异步导入任务并发锁（import_lock:{user_id}，2 小时防死锁）
 */
class RedisCache
{
    /**
     * by_cell 缓存 key
     */
    public static function cellCacheKey(string $type, string $identifier): string
    {
        // type: '4g' or '5g'
        return "{$type}_cell:{$identifier}";
    }

    /**
     * 读取 by_cell 缓存
     * @return mixed|null 返回缓存数据；若为空标记返回 'null' 字符串；未命中返回 null
     */
    public static function getCell(string $type, string $identifier)
    {
        $key = self::cellCacheKey($type, $identifier);
        $cached = Cache::store('redis')->get($key);
        return $cached;
    }

    /**
     * 写入 by_cell 缓存（24 小时）
     */
    public static function setCell(string $type, string $identifier, $data): void
    {
        $key = self::cellCacheKey($type, $identifier);
        Cache::store('redis')->set($key, $data, 86400);
    }

    /**
     * 写入空标记（5 分钟，防穿透）
     */
    public static function setCellNull(string $type, string $identifier): void
    {
        $key = self::cellCacheKey($type, $identifier);
        Cache::store('redis')->set($key, 'null', 300);
    }

    /**
     * 删除 by_cell 缓存
     */
    public static function delCell(string $type, string $identifier): void
    {
        $key = self::cellCacheKey($type, $identifier);
        Cache::store('redis')->rm($key);
    }

    /**
     * 每日查询次数计数（Redis 自增 + 当日过期）
     * @return int 当前已查询次数
     */
    public static function incrDailyQuery(int $userId): int
    {
        $key = 'daily_query:' . $userId . ':' . date('Ymd');
        $count = Cache::store('redis')->inc($key);
        // 第一次自增时设置过期时间（次日 0 点 + 1 天）
        if ($count == 1) {
            $expireAt = strtotime('tomorrow') + 86400;
            Cache::store('redis')->expire($key, $expireAt - time());
        }
        return $count;
    }

    /**
     * 获取今日已查询次数
     */
    public static function getDailyQuery(int $userId): int
    {
        $key = 'daily_query:' . $userId . ':' . date('Ymd');
        return (int)Cache::store('redis')->get($key) ?: 0;
    }

    /**
     * 批量上传接口限流计数（60 次/分钟）
     * @return int 当前 60 秒内已请求次数
     */
    public static function incrBatchUploadRate(int $userId): int
    {
        $key = 'rate_limit:batch_upload:' . $userId;
        $count = Cache::store('redis')->inc($key);
        if ($count == 1) {
            Cache::store('redis')->expire($key, 60);
        }
        return $count;
    }

    /**
     * 导入任务并发锁
     * 使用 Redis 原生 setnx 保证原子性，2 小时后自动过期防死锁
     */
    public static function acquireImportLock(int $userId): bool
    {
        $key = 'import_lock:' . $userId;
        // ThinkPHP 5.1 通过 Cache::store('redis')->handler() 获取原生 Redis 实例
        $redis = Cache::store('redis')->handler();
        $result = $redis->setnx($key, time());
        $redis->expire($key, 7200);  // 2 小时过期，防死锁
        return (bool)$result;
    }

    /**
     * 释放导入任务并发锁
     */
    public static function releaseImportLock(int $userId): void
    {
        Cache::store('redis')->rm('import_lock:' . $userId);
    }
}
