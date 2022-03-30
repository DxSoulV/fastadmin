<?php

namespace app\common\model;

/**
 * 小区分润模型
 * Class CommunityDealerSetting
 * @package app\common\model
 */
class CommunityDealerSetting extends BaseModel
{
    // 自动写入时间戳字段
    protected $autoWriteTimestamp = 'int';
    // 定义时间戳字段名
    protected $createTime = 'createtime';
    protected $updateTime = 'updatetime';
    // 表
    protected $name = 'community_dealer_setting';

    /**
     * 小区分润设置详情
     * @param $community_id
     * @return \app\api\model\CommunityChargePrice|null
     * @throws \think\exception\DbException
     */
    public static function detail($community_id)
    {
        return static::get(compact('community_id'));
    }

}