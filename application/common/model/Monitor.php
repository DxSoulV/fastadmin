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
    // 自动写入时间戳字段
    protected $autoWriteTimestamp = 'int';
    // 定义时间戳字段名
    protected $createTime = 'createtime';
    protected $updateTime = 'updatetime';
    // 表
    protected $name = 'monitor_device_alarm';

    /**
     * 新增记录
     * @param $data
     */
    public static function add($data)
    {
        $model = new static;
        $model->save($data);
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
