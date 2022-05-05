<?php

namespace app\api\model;

use app\api\model\task\TasksLog as TasksLogModel;
use app\common\enum\TaskType;
use think\Exception;
use app\common\model\CommunityMonitorDevice as CommunityMonitorDeviceModel;

/**
 * 小区充电点模型
 * Class CommunityChargeDevice
 * @package app\api\model
 */
class CommunityMonitorDevice extends CommunityMonitorDeviceModel
{
    /**
     * 隐藏字段
     * @var array
     */
    protected $hidden = [
        'id',
        'work_mode',
        'community_monitor_point_id',
        'company_id',
        'deletetime',
        'createtime',
        'updatetime',
    ];

    /**
     * @throws \think\exception\DbException
     * @throws Exception
     */
    public function getDetail($where)
    {
        $detail = self::detail($where);
        if(empty($detail)) {
            $this->error = "设备不存在";
            return null;
        }
        return $detail;
    }

    /**
     * 施工新增充电桩
     * @param $user
     * @param $task
     * @param $point
     * @param $data
     * @return false|mixed
     */
    public function add($user, $task, $point, $data)
    {
        // 验证参数是否合法
        if (empty($task)) {
            $this->error = '施工任务不存在';
            return false;
        }
        if (empty($point)) {
            $this->error = '监控点不存在';
            return false;
        }
        if($task['community_id'] != $point['community_id']) {
            $this->error = '施工权限和充电点不一致';
            return false;
        }
        if(!in_array(10, explode(",", $task['type'])) || !in_array($user['id'], explode(",", $task['users_ids']))) {
            $this->error = "无施工权限";
        }
        return $this->transaction(function () use ($user, $data) {
            // 插入数据
            $status = $this->save($data);
            // 记录施工任务日志
            TasksLogModel::add([
                'users_id' => $user['id'],
                'type' => TaskType::CREATE_MONITOR_DEVICE,
                'describe' => json_encode($data, JSON_UNESCAPED_UNICODE)
            ]);
            return $status;
        });
    }

}
