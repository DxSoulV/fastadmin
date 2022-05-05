<?php

namespace app\api\controller\community\monitor;

use app\api\model\CommunityMonitorPoint as CommunityMonitorPointModel;
use app\api\model\CommunityTask as CommunityTaskModel;
use app\common\controller\Api;
use app\api\model\CommunityMonitorDevice as CommunityMonitorDeviceModel;

/**
 * 小区-监控设备管理
 * Class Device
 * @package app\api\controller\community\monitor
 */
class Device extends Api
{
    /* @var CommunityMonitorDeviceModel $model */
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
        $this->model = new CommunityMonitorDeviceModel;
        $this->user = $this->getUser();
    }

    /**
     * @param $task_id
     * @param $point_id
     * @param $serial_no
     * @return array|void
     * @throws \think\Exception
     * @throws \think\exception\DbException
     */
    public function add($task_id, $point_id, $serial_no, $work_mode)
    {
        $task = (new CommunityTaskModel)->getDetail($task_id);
        $point = (new CommunityMonitorPointModel)->getDetail($point_id);
        $result = $this->model->add($this->user, $task, $point, [
            'serial_no' => $serial_no,
            'work_mode' => $work_mode,
            'community_monitor_point_id' => $point_id,
            'community_id' => $task['community_id'],
            'company_id' => $task['company_id']
        ]);
        if ($result) {
            return $this->renderSuccess();
        }
        return $this->error($this->model->getError());
    }

}