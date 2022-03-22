<?php

namespace app\api\validate\community\charge;

use think\Validate;

class Order extends Validate
{
    /**
     * 验证规则
     * @var array
     */
    protected $rule = [

        // 设备序列号
        'serial_no' => [
            'require',
            'alphaNum'
        ],

        // 充电端口号
        'charge_port' => [
            'require',
            'number',
            'gt' => 0
        ],

        // 充电时长
        'charge_times' => [
            'require',
            'number',
            'gt' => 0
        ],

        // 小区id
        'community_id' => [
            'require',
            'number',
            'gt' => 0
        ]

    ];

    /**
     * 验证场景
     * @var array
     */
    protected $scene = [
        'communityCharge' => ['serial_no', 'charge_port', 'charge_times', 'community_id'],
//        'cart' => ['cart_ids'],
    ];

}
