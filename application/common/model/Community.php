<?php

namespace app\common\model;

use app\common\library\helper;

/**
 * 优惠券模型
 * Class Coupon
 * @package app\common\model
 */
class Community extends BaseModel
{
    // 自动写入时间戳字段
    protected $autoWriteTimestamp = 'int';
    // 定义时间戳字段名
    protected $createTime = 'createtime';
    protected $updateTime = 'updatetime';
    // 表
    protected $name = 'community';

    /**
     * 追加字段
     * @var array
     */
    protected $append = [
    ];

    /**
     * 小区详情
     * @param $commuity_id
     * @return null|static
     * @throws \think\exception\DbException
     */
    public static function detail($commuity_id)
    {
        return self::get($commuity_id);
    }

}
