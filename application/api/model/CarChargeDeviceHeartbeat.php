<?php

namespace app\api\model;

use app\common\model\CarChargeDeviceHeartbeat as CarChargeDeviceHeartbeatModel;

/**
 * 小区充电点模型
 * Class CarChargeDeviceHeartbeat
 * @package app\api\model
 */
class CarChargeDeviceHeartbeat extends CarChargeDeviceHeartbeatModel
{
    /**
     * 隐藏字段
     * @var array
     */
    protected $hidden = [
        'id',
        'voltage',
        'wireless_signal',
        'env_temperature',
        'createtime',
        'updatetime'
    ];

    public function getDetail($serial_no)
    {
        return self::detail($serial_no);
    }

}
