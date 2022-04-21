<?php

namespace app\common\enum\community\charge;

use app\common\enum\EnumBasics;

/**
 * 订单状态枚举类
 * Class OrderStatus
 * @package app\common\enum\community\charge
 */
class OrderStatus extends EnumBasics
{
    const ORDER_CANCELED = -9;

    const ORDER_SUBMITTED = 3900;

    const ORDER_PAID = 6900;

    const ORDER_CHARGING = 7900;

    const ORDER_SETTLED = 9000;

}