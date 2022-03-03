<?php

namespace app\common\model\dealer;

use app\common\model\BaseModel;

/**
 * 分销商组织模型
 * Class Apply
 * @package app\common\model\dealer
 */
class Group extends BaseModel
{
    protected $name = 'dealer_group';

    /**
     * 获取分销商组织信息
     * @param $user_id
     * @return null|static
     * @throws \think\exception\DbException
     */
    public static function detail($group_id)
    {
        return self::get($group_id);
    }

    /**
     * 是否为分销商
     * @param $user_id
     * @return bool
     * @throws \think\exception\DbException
     */
    public static function isGroupOwner($user_id)
    {
        $dealer = self::detail($user_id);
        return !!$dealer && !$dealer['is_delete'];
    }

    /**
     * 新增分销商组织记录
     * @param $user_id
     * @param $data
     * @return false|int
     * @throws \think\exception\DbException
     */
    public static function add($user_id, $data)
    {
        $model = static::detail($user_id) ?: new static;
        return $model->save(array_merge([
            'users_id' => $user_id,
            'is_delete' => 0,
            'company_id' => $model::$company_id
        ], $data));
    }

}