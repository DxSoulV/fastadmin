<?php

namespace app\common\enum\charge;

use app\common\enum\EnumBasics;

/**
 * 充电桩端口状态枚举类
 * Class PortStatus
 * @package app\common\enum\charge
 */
class PortStatus extends EnumBasics
{
    const FREE = "00";

    const CHARGING = "01";

    const HAVE_NOT_START = "02";

    const HAVE_BUT_FULL = "03";

    const CAN_NOT_MEASURE = "04";

    const FU_CONG = "05";

    const STORAGE_ERROR = "06";

    const TAN_PIAN_KA_ZHU = "07";

    const BAO_XIAN_ERROR = "08";

    const SHORT_CIRCLE = "09";

    const HUO_ER_ERROR = "0A";

    const JI_DIAN_QI_ERROR = "0B";

    const JI_DIAN_QI_NIAN_LIAN = "0C";

    const FU_ZAI_SHORT_CIRCLE = "0D";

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
            self::HAVE_NOT_START => [
                'value' => self::HAVE_NOT_START,
                'describe' => '有充电器但未充电（用户未启动充电）',
            ],
            self::HAVE_BUT_FULL => [
                'value' => self::HAVE_BUT_FULL,
                'describe' => '有充电器但未充电（已充满电）',
            ],
            self::CAN_NOT_MEASURE => [
                'value' => self::CAN_NOT_MEASURE,
                'describe' => '该路无法计量',
            ],
            self::FU_CONG => [
                'value' => self::FU_CONG,
                'describe' => '浮充',
            ],
            self::STORAGE_ERROR => [
                'value' => self::STORAGE_ERROR,
                'describe' => '存储器损坏',
            ],
            self::TAN_PIAN_KA_ZHU => [
                'value' => self::TAN_PIAN_KA_ZHU,
                'describe' => '插座弹片卡住故障',
            ],
            self::BAO_XIAN_ERROR => [
                'value' => self::BAO_XIAN_ERROR,
                'describe' => '接触不良或保险丝烧断故障',
            ],
            self::SHORT_CIRCLE => [
                'value' => self::SHORT_CIRCLE,
                'describe' => '短路',
            ],
            self::HUO_ER_ERROR => [
                'value' => self::HUO_ER_ERROR,
                'describe' => '霍尔开关损坏（即插入检测传感器）',
            ],
            self::JI_DIAN_QI_ERROR => [
                'value' => self::JI_DIAN_QI_ERROR,
                'describe' => '预检-继电器坏或保险丝断',
            ],
            self::JI_DIAN_QI_NIAN_LIAN => [
                'value' => self::JI_DIAN_QI_NIAN_LIAN,
                'describe' => '预检-继电器粘连',
            ],
            self::FU_ZAI_SHORT_CIRCLE => [
                'value' => self::FU_ZAI_SHORT_CIRCLE,
                'describe' => '预检-负载短路',
            ]
        ];
    }
}