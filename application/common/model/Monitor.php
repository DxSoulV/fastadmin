<?php

namespace app\common\model;

use app\common\exception\BaseException;
use app\common\library\RedisKey;

/**
 * 监控模型类
 * Class Monitor
 * @package app\common\model
 */
class Monitor extends BaseModel
{
    protected $name = 'recharge';

    /**
     * 充值列表
     * @return \app\api\model\CommunityChargePrice|null
     * @throws \think\exception\DbException
     */
    public static function lists()
    {
        return static::all();
    }

    /**
     * 从缓存中获取告警
     * @param $serial_no
     * @return mixed|null|static
     * @throws BaseException
     * @throws \think\exception\DbException
     */
    public static function getMonitorAlarmCache($serial_no)
    {
        return self::$redis->get(RedisKey::AIRPLUS_MONITOR_ALARM_CACHE . ":" . $serial_no);
    }

    /**
     * 设置告警
     * @param $serial_no
     * @return mixed|null|static
     * @throws BaseException
     * @throws \think\exception\DbException
     */
    public static function setMonitorAlarmCache($serial_no, $eventId, $timeout = 300)
    {
        return self::$redis->set(RedisKey::AIRPLUS_MONITOR_ALARM_CACHE . ":" . $serial_no, $eventId, $timeout);
    }


}
