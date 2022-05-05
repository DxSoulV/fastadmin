<?php

namespace app\common\model;

/**
 * 小区监控设备模型
 * Class CommunityMonitorDevice
 * @package app\common\model
 */
class CommunityMonitorDevice extends BaseModel
{
    // 自动写入时间戳字段
    protected $autoWriteTimestamp = 'int';
    // 定义时间戳字段名
    protected $createTime = 'createtime';
    protected $updateTime = 'updatetime';
    // 表
    protected $name = 'community_monitor_device';

    /**
     * 获取设备信息
     * @param $data
     * @return null|static
     * @throws \think\exception\DbException
     */
    public static function detail($data)
    {
        return static::get($data);
    }
}