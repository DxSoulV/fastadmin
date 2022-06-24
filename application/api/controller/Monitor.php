<?php

namespace app\api\controller;

use app\api\model\Monitor as MonitorModel;
use app\common\controller\Api;

/**
 * 监控中心
 * Class Monitor
 * @package app\api\controller
 */
class Monitor extends Api
{
    /**
     * @var \app\api\model\Monitor
     */
    private $model;

    /**
     * 构造方法
     * @throws \app\common\exception\BaseException
     * @throws \think\exception\DbException
     */
    public function _initialize()
    {
        parent::_initialize();
        $this->model = new MonitorModel;
    }
    /**
     * 告警
     * @return array
     * @throws \think\exception\DbException
     */
    public function alarm()
    {
        $params = $this->request->param();
        log_write($params);
        if(key_exists('terminal', $params)) {
            return $this->model->heartBeatProcess($params);
        } else {
            $file = $this->request->file('file');
            if($this->model->alarmMessageProcess($params, $file)) {
                $this->renderSuccess();
            } else {
                $this->error($this->model->getError());
            }
        }
    }

    /**
     * get alarm detail
     * @param $eventId
     * @return void
     */
    public function detail($eventId)
    {
        $list = $this->model->getList($eventId);
        return $this->renderSuccess(compact('list'));
    }
}