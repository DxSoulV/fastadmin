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
        return static::get(function ($query) use ($community_id) {
//            $query->where('deletetime IS NULL')->where(compact('community_id'));
            $query->where(compact('community_id'));
        });
    }

}