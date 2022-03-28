<?php

namespace app\api\controller\powers;

use app\api\controller\Controller;
use app\api\model\user\PowersLog as PowersLogModel;
use app\common\controller\Api;

/**
 * 余额账单明细
 * Class Log
 * @package app\api\controller\powers
 */
class Log extends Api
{
    /**
     * 电力账单明细列表
     * @return array
     * @throws \app\common\exception\BaseException
     * @throws \think\exception\DbException
     */
    public function lists()
    {
        $user = $this->getUser();
        $list = (new PowersLogModel)->getList($user['id']);
        return $this->renderSuccess(compact('list'));
    }

}