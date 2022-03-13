<?php

namespace app\common\model;

/**
 * 小区充电设备模型
 * Class CommunityChargeDevice
 * @package app\common\model
 */
class CommunityChargeDevice extends BaseModel
{
    protected $name = 'community_charge_device';

    /**
     * 获取设备信息
     * @param $where
     * @return null|static
     * @throws \think\exception\DbException
     */
    public static function detail($where, $with = [])
    {
        $filter = ['deletetime IS NULL'];
        if (is_array($where)) {
            $filter = array_merge($filter, $where);
        } else {
            $filter['serial_no'] = $where;
        }
        var_dump($filter);
        return static::get($filter, $with);
    }
}