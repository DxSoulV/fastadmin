<?php

namespace app\api\controller\user\device;

use app\api\model\CommunityChargeOrder as OrderModel;
use app\api\model\Users;
use app\common\controller\Api;

/**
 * 用户订单设备结算消息
 * Class Order
 * @package app\api\controller\user\device
 */
class Order extends Api
{
    /**
     * 构造方法
     * @throws \app\common\exception\BaseException
     * @throws \think\exception\DbException
     */
    public function _initialize()
    {
        parent::_initialize();
    }

    /**
     * @param $order_no
     * @param $serial_no
     * @param $charge_time
     * @return array|void
     * @throws \app\common\exception\BaseException
     * @throws \think\Exception
     * @throws \think\exception\DbException
     */
    public function settle($order_no, $serial_no, $charge_time)
    {
        $model = OrderModel::getOrderDetailByOrderNo($order_no, $serial_no);
        var_dump($model);
        if ($model->settle(Users::detail($model['users_id']), $charge_time)) {
            return $this->renderSuccess();
        }
        return $this->error($model->getError());
    }

}
