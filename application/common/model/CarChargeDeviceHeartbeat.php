<?php

namespace app\common\model;

/**
 * 充电设备心跳包
 * Class CarChargeDeviceHeartbeat
 * @package app\common\model
 */
class CarChargeDeviceHeartbeat extends BaseModel
{
    protected $name = 'car_charge_device_heartbeat';

    /**
     * 获取设备心跳信息
     * @param $serial_no
     * @return null|static
     * @throws \think\exception\DbException
     */
    public static function detail($serial_no)
    {
        return static::get(function ($query) use ($serial_no) {
            $query->where(compact('serial_no'));
        });
    }
}