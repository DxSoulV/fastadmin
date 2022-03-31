<?php

namespace app\common\enum;

/**
 * 分销商类型枚举类
 * Class PartnerType
 * @package app\common\enum
 */
class PartnerType extends EnumBasics
{
    // 后台用户
    const ADMIN = 10;

    // 前台用户
    const USER = 20;

    /**
     * 获取分销商类型值
     * @return array
     */
    public static function data()
    {
        return [
            self::ADMIN => [
                'name' => '后台用户',
                'value' => self::ADMIN,
            ],
            self::USER => [
                'name' => 'APP用户',
                'value' => self::USER,
            ],
        ];
    }

    /**
     * 获取订单类型名称
     * @return array
     */
    public static function getTypeName()
    {
        static $names = [];
        if (empty($names)) {
            foreach (self::data() as $item)
                $names[$item['value']] = $item['name'];
        }
        return $names;
    }

}