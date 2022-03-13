<?php

namespace app\api\model;

use app\common\model\CommunityChargeDevice as CommunityChargeDeviceModel;
use app\common\model\CommunityChargePrice as CommunityChargePriceModel;

/**
 * 小区充电点模型
 * Class CommunityChargeDevice
 * @package app\api\model
 */
class CommunityChargeDevice extends CommunityChargeDeviceModel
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
        'price.id',
        'price.company_id',
        'price.deletetime',
        'price.createtime',
        'price.updatetime',
    ];

    public function getDetail($serial_no)
    {
        $detail = self::detail($serial_no);
        $detail['price'] = CommunityChargePriceModel::detail($detail['community_id']);
        return $detail;
    }

}
