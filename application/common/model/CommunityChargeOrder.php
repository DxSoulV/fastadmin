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
    public function point()
    {
        $module = self::getCalledModule() ?: 'common';
        return $this->belongsTo("app\\{$module}\\model\\CommunityChargePoint", 'community_charge_point_id', 'id', [], 'LEFT')->setEagerlyType(0);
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
     * 订单详情
     * @param $order_no
     * @return void
     * @throws \think\exception\DbException
     */
    public static function detail($order_no)
    {
        return static::get(compact('order_no'));
    }

}