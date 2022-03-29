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
    // 自动写入时间戳字段
    protected $autoWriteTimestamp = 'int';
    // 定义时间戳字段名
    protected $createTime = 'createtime';
    protected $updateTime = 'updatetime';
    // 表
    protected $name = 'community_charge_order';

    /**
     * 订单商品列表
     * @return \think\model\relation\belongsTo
     */
    public function points()
    {
        $module = self::getCalledModule() ?: 'common';
        return $this->belongsTo("app\\{$module}\\model\\CommunityChargePoint", 'community_charge_point_id', 'id', [], 'LEFT')->setEagerlyType(0)->field("name");
    }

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
            $query->where(compact('community_id'));
        });
    }

}