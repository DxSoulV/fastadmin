<?php

namespace app\common\model;

/**
 * 小区施工任务模型
 * Class CommunityTask
 * @package app\common\model
 */
class CommunityTask extends BaseModel
{
    // 自动写入时间戳字段
    protected $autoWriteTimestamp = 'int';
    // 日期格式
    protected $dateFormat = 'Y-m-d H:i:s';
    // 定义时间戳字段名
    protected $createTime = 'createtime';
    protected $updateTime = 'end_time';
    // 表
    protected $name = 'community_task';

    /**
     * 施工任务关联小区
     * @return \think\model\relation\belongsTo
     */
    public function community()
    {
        $module = self::getCalledModule() ?: 'common';
        return $this->belongsTo("app\\{$module}\\model\\Community", 'community_id', 'id', [], 'LEFT')->setEagerlyType(0);
    }

    /**
     * 详情
     * @param $task_id
     * @return \app\api\model\CommunityTask|null
     * @throws \think\exception\DbException
     */
    public static function detail($task_id)
    {
        return static::get($task_id);
    }
}