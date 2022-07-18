<?php

namespace app\api\model;

use app\common\model\CarChargeDeviceRegister as CarChargeDeviceRegisterModel;

/**
 * 注册包模型
 * Class CarChargeDeviceRegister
 * @package app\api\model
 */
class CarChargeDeviceRegister extends CarChargeDeviceRegisterModel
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
