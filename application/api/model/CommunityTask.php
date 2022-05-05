<?php

namespace app\api\model;

use app\common\model\CommunityTask as CommunityTaskModel;

/**
 * 小区施工任务模型
 * Class CommunityTask
 * @package app\api\model
 */
class CommunityTask extends CommunityTaskModel
{
    /**
     * 隐藏字段
     * @var array
     */
    protected $hidden = [
        'company_id',
        'community_id',
        'users_ids',
        'deletetime',
        'createtime',
//        'community.id',
    ];

    /**
     * 获取施工任务列表
     * @param $user_id
     * @return bool|\PDOStatement|string|\think\Collection
     * @throws \think\db\exception\DataNotFoundException
     * @throws \think\db\exception\ModelNotFoundException
     * @throws \think\exception\DbException
     */
    public function getList($user_id)
    {
        $where = sprintf("community_task.users_ids = %d OR community_task.users_ids LIKE '%s' OR community_task.users_ids LIKE '%s' OR community_task.users_ids LIKE '%s'", $user_id, "%" . $user_id . ",%", "%," . $user_id . "%", "%," . $user_id . ",%");
        return $this->with(['community'])
            ->where($where)
            ->where('end_time', 'egt', time())
            ->select();
    }

    /**
     * 获取施工任务数量
     * @param $user_id
     * @return int|string
     * @throws \think\Exception
     */
    public function getCount($user_id)
    {
        $where = sprintf("community_task.users_ids = %d OR community_task.users_ids LIKE '%s' OR community_task.users_ids LIKE '%s' OR community_task.users_ids LIKE '%s'", $user_id, "%" . $user_id . ",%", "%," . $user_id . "%", "%," . $user_id . ",%");
        return $this->where($where)
            ->where('end_time', 'egt', time())
            ->count();
    }

    /**
     * 施工任务详情
     * @param $task_id
     * @return CommunityTask|null
     * @throws \think\exception\DbException
     */
    public function getDetail($task_id)
    {
        return self::detail($task_id);
    }

}
