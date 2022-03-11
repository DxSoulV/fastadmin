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
