<?php

namespace app\api\controller\user;

use app\common\controller\Api;
use app\api\model\recharge\Order as RechargeOrderModel;

/**
 * 用户充值管理
 * Class Coupon
 * @package app\api\controller
 */
class Recharge extends Api
{
    /* @var RechargeOrderModel $model */
    private $model;

    /* @var \app\api\model\Users $model */
    private $user;

    /**
     * 构造方法
     * @throws \app\common\exception\BaseException
     * @throws \think\exception\DbException
     */
    public function _initialize()
    {
        parent::_initialize();
        $this->model = new RechargeOrderModel;
        $this->user = $this->getUser();
    }

    /**
     * 用户充值列表
     * @param double $lng
     * @param double $lat
     * @return array
     * @throws \think\db\exception\DataNotFoundException
     * @throws \think\db\exception\ModelNotFoundException
     * @throws \think\exception\DbException
     */
    public function lists()
    {
        $list = $this->model->getList($this->user['id']);
        return $this->renderSuccess(compact('list'));
    }

    public function detial($order_no)
    {
        $model = $this->model->getPayDetail($order_no);
        return $this->renderSuccess(compact('model'));
    }

}