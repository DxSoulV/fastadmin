<?php

namespace app\api\model;

use app\api\model\task\TasksLog as TasksLogModel;
use app\common\enum\TaskType;
use app\common\model\CommunityMonitorPoint as CommunityMonitorPointModel;
use think\Exception;

/**
 * 小区监控点模型
 * Class CommunityMonitorPoint
 * @package app\api\model
 */
class CommunityMonitorPoint extends CommunityMonitorPointModel
{
    /**
     * 隐藏字段
     * @var array
     */
    protected $hidden = [
        'company_id',
        'deletetime',
        'createtime',
        'updatetime',
    ];

    /**
     * 获取点列表
     * @param $community_id
     * @return bool|\PDOStatement|string|\think\Collection
     * @throws \think\db\exception\DataNotFoundException
     * @throws \think\db\exception\ModelNotFoundException
     * @throws \think\exception\DbException
     */
    public function getList($community_id)
    {
        return $this->where('community_id', '=', $community_id)
            ->select();
    }

    /**
     * 获取点数量
     * @param $community_id
     * @return int|string
     * @throws \think\Exception
     */
    public function getCount($community_id)
    {
        return $this->where('community_id', '=', $community_id)
            ->count();
    }

    /**
     * @throws \think\exception\DbException
     * @throws Exception
     */
    public function getDetail($where)
    {
        $detail = self::detail($where);
        if(empty($detail)) {
            $this->error = "监控点不存在";
            return null;
        }
        return $detail;
    }

    /**
     * 施工新增监控点
     * @param $user
     * @param $task
     * @param $data
     * @return false|mixed
     */
    public function add($user, $task, $data)
    {
        // 验证参数是否合法
        if (empty($task)) {
            $this->error = '施工任务不存在';
            return false;
        }
        if(!in_array(10, explode(",", $task['type'])) || !in_array($user['id'], explode(",", $task['users_ids']))) {
            $this->error = "无施工权限";
        }
        return $this->transaction(function () use ($user, $data) {
            // 插入数据
            $status = $this->save($data);
            // 记录施工任务日志
            $data['point_id'] = $status;
            TasksLogModel::add([
                'users_id' => $user['id'],
                'type' => TaskType::CREATE_MONITOR_POINT,
                'describe' => json_encode($data, JSON_UNESCAPED_UNICODE)
            ]);
            return $status;
        });
    }

}
