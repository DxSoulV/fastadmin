<?php

namespace app\common\model;

/**
 * 充电设备注册包
 * Class CarChargeDeviceRegister
 * @package app\common\model
 */
class CarChargeDeviceRegister extends BaseModel
{
    protected $name = 'car_charge_device_register';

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