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
    // 定义时间戳字段名
    protected $end_time = 'end_time';
    protected $deletetime = 'deletetime';
    protected $createtime = 'createtime';
    protected $updatetime = false;
    // 表
    protected $name = 'community_task';
}