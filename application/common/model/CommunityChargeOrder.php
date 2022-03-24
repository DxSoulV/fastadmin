<?php

namespace app\common\model;

use app\common\service\Order as OrderService;

/**
 * 小区充电订单模型
 * Class CommunityChargeOrder
 * @package app\common\model
 */
class CommunityChargeOrder extends BaseModel
{
    protected $name = 'community_charge_order';

    /**
     * 生成订单号
     * @return string
     */
    public function orderNo()
    {
        return OrderService::createOrderNo();
    }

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