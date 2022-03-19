<?php

namespace app\api\model\recharge;

use app\common\model\recharge\OrderPlan as OrderPlanModel;

/**
 * 用户充值订单套餐快照模型
 * Class OrderPlan
 * @package app\api\model\recharge
 */
class OrderPlan extends OrderPlanModel
{
    /**
     * 新增记录
     * @param $orderId
     * @param $data
     * @return false|int
     */
    public function add($orderId, $data)
    {
        return $this->save([
            'recharge_order_id' => $orderId,
            'recharge_plan_id' => $data['id'],
            'plan_name' => $data['name'],
            'amount' => $data['amount'],
            'powers' => $data['powers'],
            'donate_powers' => $data['donate_powers'],
            'company_id' => self::$company_id
        ]);
    }

}