<?php

namespace app\common\model;

/**
 * 小区充电设备模型
 * Class CommunityChargeDevice
 * @package app\common\model
 */
class CommunityChargeDevice extends BaseModel
{
    protected $name = 'community_charge_device';

    /**
     * 获取设备信息
     * @param $serial_no
     * @return null|static
     * @throws \think\exception\DbException
     */
    public static function detail($serial_no)
    {
        return static::get(function ($query) use ($serial_no) {
            $query->where('deletetime IS NULL')->where('serial_no', 'eq', $serial_no);
        });
    }
}