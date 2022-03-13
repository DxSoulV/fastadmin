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
     * 小区充电价格详情
     * @param $community_id
     * @return \app\api\model\CommunityChargePrice|null
     * @throws \think\exception\DbException
     */
    public static function detail($community_id)
    {
        $data[] = "deletetime IS NULL";
        $data['community_id'] = $community_id;
        return self::get($data);
    }

}