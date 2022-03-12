<?php

namespace app\common\model;

/**
 * 小区充电价格模型
 * Class CommunityChargePrice
 * @package app\common\model
 */
class CommunityChargePrice extends BaseModel
{
    protected $name = 'community_charge_price';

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