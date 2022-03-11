<?php

namespace app\common\model;

use think\Hook;

/**
 * 小区充电点模型
 * Class CommunityPoint
 * @package app\common\model
 */
class CommunityPoint extends BaseModel
{
    protected $name = 'community_point';

    /**
     * 追加字段
     * @var array
     */
    protected $append = [];

    /**
     * 模型初始化
     */
    public static function init()
    {
        parent::init();
    }

}