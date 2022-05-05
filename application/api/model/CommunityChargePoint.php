<?php

namespace app\api\model;

use app\api\model\ChargeDeviceHeartbeat as ChargeDeviceHeartbeatModel;
use app\api\model\CommunityChargePrice as CommunityChargePriceModel;
use app\api\model\task\TasksLog as TasksLogModel;
use app\common\enum\TaskType;
use app\common\model\CommunityChargePoint as CommunityChargePointModel;
use think\Exception;

/**
 * 小区充电点模型
 * Class CommunityChargePoint
 * @package app\api\model
 */
class CommunityChargePoint extends CommunityChargePointModel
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
     * 获取小区充电点列表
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
     * 获取小区充电点数量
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
            $this->error = "充电点不存在";
            return null;
        }
        return $detail;
    }

    /**
     * 施工新增充电点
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
        if(!in_array(20, explode(",", $task['type'])) || !in_array($user['id'], explode(",", $task['users_ids']))) {
            $this->error = "无施工权限";
        }
        return $this->transaction(function () use ($user, $data) {
            // 插入数据
            $status = $this->save($data);
            // 记录施工任务日志
            $data['point_id'] = $status;
            TasksLogModel::add([
                'users_id' => $user['id'],
                'type' => TaskType::CREATE_CHARGE_POINT,
                'describe' => json_encode($data, JSON_UNESCAPED_UNICODE)
            ]);
            return $status;
        });
    }

}
