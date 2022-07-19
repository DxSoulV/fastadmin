<?php

namespace app\common\enum\charge;

use app\common\enum\EnumBasics;

/**
 * 汽车充电桩端口状态枚举类
 * Class ChargeStatus
 * @package app\common\enum\charge
 */
class CarChargeStatus extends EnumBasics
{
    const SUCCESS = "00";

    const PORT_NOT_INSERT = "01";

    const PORT_STAT_SAME_AS_COMMAND = "02";

    const PORT_EXCEPTION = "03";

    const NO_SUCH_PORT = "04";

    const MULTI_PEND_PORT = "05";

    const POWER_EXCEED_LIMIT = "06";

    const STORAGE_ERROR = "07";

    const BAO_XIAN_ERROR = "08";

    const JI_DIAN_QI_NIAN_LIAN = "09";

    const FU_ZAI_SHORT_CIRCLE = "0A";

    /**
     * 获取订单类型值
     * @return array
     */
    public static function data()
    {
        return [
            self::SUCCESS => [
                'value' => self::SUCCESS,
                'describe' => '执行成功',
            ],
            self::PORT_NOT_INSERT => [
                'value' => self::PORT_NOT_INSERT,
                'describe' => '端口未插充电器（不执行）',
            ],
            self::PORT_STAT_SAME_AS_COMMAND => [
                'value' => self::PORT_STAT_SAME_AS_COMMAND,
                'describe' => '端口状态和充电命令相同（不执行）',
            ],
            self::PORT_EXCEPTION => [
                'value' => self::PORT_EXCEPTION,
                'describe' => '端口故障（执行）',
            ],
            self::NO_SUCH_PORT => [
                'value' => self::NO_SUCH_PORT,
                'describe' => '无此端口号（不执行）',
            ],
            self::MULTI_PEND_PORT => [
                'value' => self::MULTI_PEND_PORT,
                'describe' => '有多个待充端口（响应FF充电命令，不执行）',
            ],
            self::POWER_EXCEED_LIMIT => [
                'value' => self::POWER_EXCEED_LIMIT,
                'describe' => '多路设备功率超标（不执行）',
            ],
            self::STORAGE_ERROR => [
                'value' => self::STORAGE_ERROR,
                'describe' => '存储器损坏',
            ],
            self::BAO_XIAN_ERROR => [
                'value' => self::BAO_XIAN_ERROR,
                'describe' => '预检-继电器坏或保险丝断',
            ],
            self::JI_DIAN_QI_NIAN_LIAN => [
                'value' => self::JI_DIAN_QI_NIAN_LIAN,
                'describe' => '预检-继电器粘连',
            ],
            self::FU_ZAI_SHORT_CIRCLE => [
                'value' => self::FU_ZAI_SHORT_CIRCLE,
                'describe' => '预检-负载短路',
            ],
        ];
    }
}