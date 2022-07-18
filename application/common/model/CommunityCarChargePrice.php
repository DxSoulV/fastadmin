<?php

namespace app\common\model;

/**
 * 小区汽车充电价格模型
 * Class CommunityCarChargePrice
 * @package app\common\model
 */
class CommunityCarChargePrice extends BaseModel
{
    // 自动写入时间戳字段
    protected $autoWriteTimestamp = 'int';
    // 定义时间戳字段名
    protected $createTime = 'createtime';
    protected $updateTime = 'updatetime';
    // 表
    protected $name = 'community_car_charge_price';

    /**
     * 充电价格详情
     * @param $id
     * @return \app\api\model\CommunityCarChargePrice|null
     * @throws \think\exception\DbException
     */
    public static function detail($id)
    {
        return self::get($id);
    }

}