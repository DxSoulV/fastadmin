<?php

namespace app\common\model;

/**
 * 充电设备注册包
 * Class ChargeDeviceRegister
 * @package app\common\model
 */
class ChargeDeviceRegister extends BaseModel
{
    protected $name = 'charge_device_register';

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