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
    // 自动写入时间戳字段
    protected $dateFormat = 'Y-m-d h:i:s';
    // 定义时间戳字段名
    protected $endTime = 'end_time';
    protected $deleteTime = 'deletetime';
    protected $createTime = 'createtime';
    protected $updateTime = 'end_time';
    // 表
    protected $name = 'community_task';
}