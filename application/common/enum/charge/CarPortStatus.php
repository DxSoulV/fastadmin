<?php

namespace app\common\enum\charge;

use app\common\enum\EnumBasics;

/**
 * 充电桩端口状态枚举类
 * Class CarPortStatus
 * @package app\common\enum\charge
 */
class CarPortStatus extends EnumBasics
{
    const FREE = 0;

    const CHARGING = 1;

    const WAIT_CAR_CONFIRM = 2;

    const HAVE_BUT_FULL = 3;

    const TIME_BOOK = 4;

    const HAVE_GUN_NOT_START = 5;

    /**
     * 获取订单类型值
     * @return array
     */
    public static function data()
    {
        return [
            self::FREE => [
                'value' => self::FREE,
                'describe' => '空闲',
            ],
            self::CHARGING => [
                'value' => self::CHARGING,
                'describe' => '充电中',
            ],
            self::WAIT_CAR_CONFIRM => [
                'value' => self::WAIT_CAR_CONFIRM,
                'describe' => '等待汽车确认中',
            ],
            self::HAVE_BUT_FULL => [
                'value' => self::HAVE_BUT_FULL,
                'describe' => '已充满',
            ],
            self::TIME_BOOK => [
                'value' => self::TIME_BOOK,
                'describe' => '定时预约',
            ],
            self::HAVE_GUN_NOT_START => [
                'value' => self::HAVE_GUN_NOT_START,
                'describe' => '已插枪但未充电',
            ]
        ];
    }
}