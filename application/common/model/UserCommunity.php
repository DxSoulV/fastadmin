<?php

namespace app\common\model;

use think\Hook;

/**
 * 用户常用小区模型
 * Class UserCommunity
 * @package app\common\model
 */
class UserCommunity extends BaseModel
{
    protected $name = 'user_community';

    /**
     * 追加字段
     * @var array
     */
    protected $append = [];

    /**
     * 订单模型初始化
     */
    public static function init()
    {
        parent::init();
    }

    /**
     * 关联用户表
     * @return \think\model\relation\BelongsTo
     */
    public function user()
    {
        return $this->belongsTo('Users');
    }

    /**
     * 优惠券详情
     * @param $coupon_id
     * @return null|static
     * @throws \think\exception\DbException
     */
    public static function detail($coupon_id)
    {
        return static::get($coupon_id);
    }

    /**
     * 设置优惠券使用状态
     * @param int $couponId 用户的优惠券id
     * @param bool $isUse 是否已使用
     * @return false|int
     */
    public static function setIsUse($couponId, $isUse = true)
    {
        return (new static)->save(['is_use' => (int)$isUse], ['user_coupon_id' => $couponId]);
    }

}