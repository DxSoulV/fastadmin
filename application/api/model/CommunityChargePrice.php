<?php

namespace app\api\model;

use app\common\model\CommunityChargePrice as CommunityChargePriceModel;

/**
 * 小区充电价格模型
 * Class CommunityChargePrice
 * @package app\api\model
 */
class CommunityChargePrice extends CommunityChargePriceModel
{
    /**
     * 隐藏字段
     * @var array
     */
    protected $hidden = [
        'id',
        'company_id',
        'deletetime',
        'createtime',
        'updatetime',
    ];

    public function getDetail($community_id)
    {
        return self::detail($community_id);
    }
}
