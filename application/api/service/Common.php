<?php

namespace app\api\service;

use app\common\enum\order\PayType as PayTypeEnum;
use app\common\enum\OrderType as OrderTypeEnum;
use app\common\library\helper;

/**
 * 商品服务类
 * Class Common
 * @package app\api\service
 */
class Common
{
    /**
     * power number calculator
     * @param $chargeTime
     * @param $chargeTimeUnit
     * @param $chargePriceUnit
     * @return false|float
     */
    public static function powerNumCalc($chargeTime, $chargeTimeUnit, $chargePriceUnit)
    {
        // 计时数量
        $chargeTimeNum = helper::bcdiv($chargeTime, $chargeTimeUnit);
        // 订单费用
        $payPrice = helper::bcmul($chargeTimeNum, $chargePriceUnit);
        // 订单电力
        return ceil($payPrice / 0.1);
    }
}