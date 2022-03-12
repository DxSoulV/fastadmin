<?php

namespace app\common\model;

/**
 * 小区充电点模型
 * Class CommunityChargePoint
 * @package app\common\model
 */
class CommunityChargePoint extends BaseModel
{
    protected $name = 'community_charge_point';

    /**
     * 追加字段
     * @var array
     */
    protected $append = [];

    /**
     * 模型初始化
     */
    public static function init()
    {
        parent::init();
    }

}