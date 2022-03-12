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

    /**
     * 小区充电价格详情
     * @param $community_id
     * @return CommunityChargePrice|null
     * @throws \think\exception\DbException
     */
    public static function detail($community_id)
    {
        $data[] = "deletetime IS NULL";
        $data['community_id'] = $community_id;
        return self::get($data);
    }

}
