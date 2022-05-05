<?php

namespace app\common\enum;

use app\common\enum\EnumBasics;

/**
 * 订单状态枚举类
 * Class TaskType
 * @package app\common\enum\
 */
class TaskType extends EnumBasics
{
    const CREATE_CHARGE_POINT = 10;             // 施工新建充电点

    const CREATE_MONITOR_POINT = 20;            // 施工新建监控点

    const CREATE_CHARGE_DEVICE = 30;            // 施工新建充电桩

    const CREATE_MONITOR_DEVICE = 40;           // 施工新建监控设备
}