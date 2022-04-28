<?php

namespace app\api\model\task;

use app\common\model\task\TasksLog as TasksLogModel;

/**
 * 施工任务模型
 * Class TasksLog
 * @package app\api\model\task
 */
class TasksLog extends TasksLogModel
{
    /**
     * 隐藏字段
     * @var array
     */
    protected $hidden = [
        'users_id',
        'remark',
        'company_id',
        'deletetime',
//        'createtime',
    ];

    /**
     * 获取账单明细列表
     * @param $userId
     * @return \think\Paginator
     * @throws \think\exception\DbException
     */
    public function getList($userId)
    {
        // 获取列表数据
        return $this->where('users_id', '=', $userId)
            ->order(['createtime' => 'desc'])
            ->paginate(15, false, [
                'query' => request()->request()
            ]);
    }

}