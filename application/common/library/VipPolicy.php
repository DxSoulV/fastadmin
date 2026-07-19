<?php

namespace app\common\library;

/**
 * VIP 权限策略
 * 依据 spec2.md 第一章「VIP 权限差异」与 6.3 节，封装 VIP 状态判定与限额计算：
 * - 普通用户：基站查询半径 ≤ 2000m，每页 ≤ 100 条，单日查询次数限制 1000 次
 * - VIP 用户：基站查询半径 ≤ 5000m，每页 ≤ 500 条，无查询次数限制
 */
class VipPolicy
{
    // 普通用户限额
    const NORMAL_RADIUS_MAX = 2000;
    const NORMAL_PER_PAGE_MAX = 100;
    const NORMAL_DAILY_QUERY_LIMIT = 1000;

    // VIP 用户限额
    const VIP_RADIUS_MAX = 5000;
    const VIP_PER_PAGE_MAX = 500;
    const VIP_DAILY_QUERY_LIMIT = 0;  // 0 表示无限

    // radius 下限（普通+VIP 共用）
    const RADIUS_MIN = 500;

    /**
     * 判断用户是否为有效 VIP
     * @param int $isVip
     * @param int $vipExpiretime
     * @return bool
     */
    public static function isVip(int $isVip, int $vipExpiretime): bool
    {
        if ($isVip !== 1) {
            return false;
        }
        // vip_expiretime == 0 表示永久 VIP
        return $vipExpiretime === 0 || $vipExpiretime > time();
    }

    /**
     * 获取 radius 上限
     */
    public static function getRadiusMax(bool $isVip): int
    {
        return $isVip ? self::VIP_RADIUS_MAX : self::NORMAL_RADIUS_MAX;
    }

    /**
     * 获取每页条数上限
     */
    public static function getPerPageMax(bool $isVip): int
    {
        return $isVip ? self::VIP_PER_PAGE_MAX : self::NORMAL_PER_PAGE_MAX;
    }

    /**
     * 获取每日查询次数限制（0 表示无限）
     */
    public static function getDailyQueryLimit(bool $isVip): int
    {
        return $isVip ? self::VIP_DAILY_QUERY_LIMIT : self::NORMAL_DAILY_QUERY_LIMIT;
    }

    /**
     * 截断 radius 到合法范围
     * @return array [截断后的 radius, 是否被截断]
     */
    public static function clampRadius(int $radius, bool $isVip): array
    {
        $max = self::getRadiusMax($isVip);
        $original = $radius;
        $radius = max(self::RADIUS_MIN, min($max, $radius));
        return [$radius, $radius !== $original];
    }

    /**
     * 截断 limit 到合法范围
     */
    public static function clampLimit(int $limit, bool $isVip): int
    {
        $max = self::getPerPageMax($isVip);
        return max(1, min($max, $limit));
    }

    /**
     * 计算剩余天数（0=已过期或永久）
     */
    public static function daysRemaining(int $vipExpiretime): int
    {
        if ($vipExpiretime === 0) {
            return 0;  // 永久 VIP 或未开通
        }
        $diff = $vipExpiretime - time();
        return $diff > 0 ? (int)ceil($diff / 86400) : 0;
    }
}
