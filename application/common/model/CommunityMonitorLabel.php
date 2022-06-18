<?php

namespace app\common\model;

/**
 * 小区监控标签模型
 * Class CommunityMonitorLabel
 * @package app\common\model
 */
class CommunityMonitorLabel extends BaseModel
{
    // 自动写入时间戳字段
    protected $autoWriteTimestamp = 'int';
    // 定义时间戳字段名
    protected $createTime = 'createtime';
    protected $updateTime = 'updatetime';
    // 表
    protected $name = 'community_monitor_label';

    /**
     * 监控点详情
     * @param $data
     * @return \app\api\model\CommunityMonitorPoint|null
     * @throws \think\exception\DbException
     */
    public static function detail($data)
    {
        return static::get($data);
    }
}