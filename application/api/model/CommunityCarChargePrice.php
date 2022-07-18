<?php

namespace app\api\model;

use app\common\model\CommunityCarChargePrice as CommunityCarChargePriceModel;

/**
 * 小区汽车充电价格模型
 * Class CommunityCarChargePrice
 * @package app\api\model
 */
class CommunityCarChargePrice extends CommunityCarChargePriceModel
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

    public function getDetail($id)
    {
        return self::detail($id);
    }
}
