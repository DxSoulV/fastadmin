<?php

namespace app\api\controller\community\task;

use app\api\controller\Controller;
use app\api\model\task\TasksLog as TasksLogModel;
use app\common\controller\Api;

/**
 * 余额账单明细
 * Class Log
 * @package app\api\controller\community\task
 */
class Log extends Api
{
    /**
     * 任务日子列表
     * @return array
     * @throws \app\common\exception\BaseException
     * @throws \think\exception\DbException
     */
    public function lists($type = 0)
    {
        $user = $this->getUser();
        $list = (new TasksLogModel)->getList($user['id'], $type);
        return $this->renderSuccess(compact('list'));
    }

}