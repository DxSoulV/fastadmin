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
        $modNum = $chargeTime % $chargeTimeUnit;
        $chargeTimeNum = floor($chargeTime / $chargeTimeUnit);
        if($modNum > 0) $chargeTimeNum += 1;
        // 订单费用
//        $payPrice = helper::bcmul($chargeTimeNum, $chargePriceUnit);
//        return ceil($payPrice / 0.1);
        return helper::bcmul($chargeTimeNum, $chargePriceUnit);
    }

    /**
     * car power number calculator
     * @param $chargePower
     * @param $chargePriceList
     * @return false|float
     */
    public static function carPowerNumCalc($chargePower, $chargePriceList)
    {
        $price = max(array_column($chargePriceList, 'power_price')) + max(array_column($chargePriceList, 'service_price'));
        // 订单费用
        return helper::bcmul($chargePower, $price);
    }
}