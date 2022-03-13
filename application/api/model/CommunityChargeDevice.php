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
        'company_id',
        'deletetime',
        'createtime',
        'updatetime',
    ];

    public function getDetail($serial_no)
    {
        $detail = self::detail($serial_no);
        var_dump($this->getLastSql());
        var_dump($detail);
        $detail['price'] = CommunityChargePriceModel::detail($detail['community_id']);
        return $detail;
    }

}
