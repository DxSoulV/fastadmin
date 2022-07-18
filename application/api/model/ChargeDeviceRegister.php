<?php

namespace app\api\model;

use app\common\model\ChargeDeviceRegister as ChargeDeviceRegisterModel;

/**
 * 注册包模型
 * Class ChargeDeviceRegister
 * @package app\api\model
 */
class ChargeDeviceRegister extends ChargeDeviceRegisterModel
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
