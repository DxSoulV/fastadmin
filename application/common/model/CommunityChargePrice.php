<?php

namespace app\common\model;

/**
 * 小区充电价格模型
 * Class CommunityChargePrice
 * @package app\common\model
 */
class CommunityChargePrice extends BaseModel
{
    // 自动写入时间戳字段
    protected $autoWriteTimestamp = 'int';
    // 定义时间戳字段名
    protected $createTime = 'createtime';
    protected $updateTime = 'updatetime';
    // 表
    protected $name = 'community_charge_price';

    /**
     * 充电价格详情
     * @param $id
     * @return \app\api\model\CommunityChargePrice|null
     * @throws \think\exception\DbException
     */
    public static function detail($id)
    {
//        return static::get(function ($query) use ($community_id) {
//            $query->where(compact('community_id'));
//        });
        return self::get($id);
    }

}