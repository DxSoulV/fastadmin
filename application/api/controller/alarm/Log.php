<?php

namespace app\api\controller\alarm;

use app\api\controller\Controller;
use app\api\model\monitor\AlarmLog as AlarmLogModel;
use app\common\controller\Api;

/**
 * 告警日志
 * Class Log
 * @package app\api\controller\alarm
 */
class Log extends Api
{
    /**
     * @var
     */
    private $model;

    /**
     * 构造方法
     * @throws \app\common\exception\BaseException
     * @throws \think\exception\DbException
     */
    public function _initialize()
    {
        $this->model = new AlarmLogModel;
    }

}