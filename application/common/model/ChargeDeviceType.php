<?php

namespace app\common\model;

/**
 * 充电设备类型模型
 * Class ChargeDeviceType
 * @package app\common\model
 */
class ChargeDeviceType extends BaseModel
{
    // 自动写入时间戳字段
    protected $autoWriteTimestamp = 'int';
    // 定义时间戳字段名
    protected $createTime = 'createtime';
    protected $updateTime = 'updatetime';
    // 表
    protected $name = 'charge_device_type';

    /**
     * 充电点详情
     * @param $data
     * @return \app\api\model\ChargeDeviceType|null
     * @throws \think\exception\DbException
     */
    public static function detail($data)
    {
        return static::get($data);
    }
}