<?php

namespace app\api\controller;

use app\api\model\Recharge as RechargeModel;
use app\common\controller\Api;

/**
 * 充值管理
 * Class Users
 * @package app\api
 */
class Recharge extends Api
{
    protected $noNeedRight = '*';

    /**
     * 充值列表
     * @return array
     */
    public function lists()
    {
        $list = (new RechargeModel)->getList();
        return $this->renderSuccess(compact('list'));
    }

}
