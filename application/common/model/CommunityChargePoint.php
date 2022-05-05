<?php

namespace app\common\model;

/**
 * 小区充电点模型
 * Class CommunityChargePoint
 * @package app\common\model
 */
class CommunityChargePoint extends BaseModel
{
    // 自动写入时间戳字段
    protected $autoWriteTimestamp = 'int';
    // 定义时间戳字段名
    protected $createTime = 'createtime';
    protected $updateTime = 'updatetime';
    // 表
    protected $name = 'community_charge_point';

    /**
     * 充电点详情
     * @param $data
     * @return \app\api\model\CommunityChargePoint|null
     * @throws \think\exception\DbException
     */
    public static function detail($data)
    {
        return static::get($data);
    }
}