<?php

namespace app\common\enum;

/**
 * 订单支付方式枚举类
 * Class WithdrawType
 * @package app\common\enum
 */
class WithdrawType extends EnumBasics
{
    // 微信提现
    const WECHAT = 10;

    // 支付宝提现
    const ALIPAY = 20;

    // 银行卡提现
    const BANK = 30;

    /**
     * 获取枚举数据
     * @return array
     */
    public static function data()
    {
        return [
            self::WECHAT => [
                'name' => '微信支付提现',
                'value' => self::WECHAT,
            ],
            self::ALIPAY => [
                'name' => '支付宝提现',
                'value' => self::ALIPAY,
            ],
            self::BANK => [
                'name' => '银行卡提现',
                'value' => self::BANK,
            ],
        ];
    }

}