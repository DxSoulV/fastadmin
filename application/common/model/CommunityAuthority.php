<?php

namespace app\common\model;

/**
 * 小区授权模型
 * Class CommunityAuthority
 * @package app\common\model
 */
class CommunityAuthority extends BaseModel
{
    // 自动写入时间戳字段
    protected $autoWriteTimestamp = 'int';
    // 定义时间戳字段名
    protected $createTime = 'createtime';
    protected $updateTime = 'updatetime';
    // 表
    protected $name = 'community_authority';

    /**
     * 追加字段
     * @var array
     */
    protected $append = [
    ];

    /**
     * 小区授权详情
     * @param $commuity_id
     * @return null|static
     * @throws \think\exception\DbException
     */
    public static function detail($commuity_id)
    {
        return self::get($commuity_id);
    }

}
