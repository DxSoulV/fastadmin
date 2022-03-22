<?php

namespace app\common\model;

/**
 * 小区充电订单模型
 * Class CommunityChargeOrder
 * @package app\common\model
 */
class CommunityChargeOrder extends BaseModel
{
    protected $name = 'community_charge_order';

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