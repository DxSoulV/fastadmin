<?php

namespace app\common\model;

/**
 * 充值模型类
 * Class Recharge
 * @package app\common\model
 */
class Recharge extends BaseModel
{
    protected $name = 'recharge';

    /**
     * 充值列表
     * @return \app\api\model\CommunityChargePrice|null
     * @throws \think\exception\DbException
     */
    public static function lists()
    {
        return static::all(function ($query) {
//            $query->where('deletetime IS NULL');
        });
    }

}
