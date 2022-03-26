<?php

namespace app\common\model\recharge;

use app\common\model\BaseModel;
use app\common\enum\recharge\order\RechargeType as RechargeTypeEnum;
use app\common\enum\recharge\order\PayStatus as PayStatusTypeEnum;

/**
 * 用户充值订单模型
 * Class Order
 * @package app\common\model\recharge
 */
class Order extends BaseModel
{
    protected $name = 'recharge_order';

    /**
     * 获取当前模型属性
     * @return array
     */
    public static function getAttributes()
    {
        return [
            // 充值方式
            'rechargeType' => RechargeTypeEnum::data(),
            // 支付状态
            'pay_status' => PayStatusTypeEnum::data(),
        ];
    }

    /**
     * 付款状态
     * @param $value
     * @return array
     */
    public function getRechargeTypeAttr($value)
    {
        return ['text' => RechargeTypeEnum::data()[$value]['name'], 'value' => $value];
    }

    /**
     * 付款状态
     * @param $value
     * @return array
     */
    public function getPayStatusAttr($value)
    {
        return ['text' => PayStatusTypeEnum::data()[$value]['name'], 'value' => $value];
    }

    /**
     * 付款时间
     * @param $value
     * @return array
     */
    public function getPayTimeAttr($value)
    {
        return [
            'text' => $value > 0 ? date('Y-m-d H:i:s', $value) : '',
            'value' => $value
        ];
    }

    /**
     * 获取订单详情
     * @param $where
     * @return static|null
     * @throws \think\exception\DbException
     */
    public static function detail($where)
    {
//        var_dump($where);
//        $model = static::get($where);
//        var_dump((new self)->getLastSql());
//        return $model;

        return static::get(function ($query) use ($where) {
            $query->where(['order_no'=>$where['order_no']])->where(['pay_status'=>$where['pay_status']]);
        });
    }

}