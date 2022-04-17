<?php

namespace app\common\model;

/**
 * 小区充电设备模型
 * Class CommunityChargeDevice
 * @package app\common\model
 */
class CommunityChargeDevice extends BaseModel
{
    // 自动写入时间戳字段
    protected $autoWriteTimestamp = 'int';
    // 定义时间戳字段名
    protected $createTime = 'createtime';
    protected $updateTime = 'updatetime';
    // 表
    protected $name = 'community_charge_device';

    /**
     * 获取设备信息
     * @param $serial_no
     * @return null|static
     * @throws \think\exception\DbException
     */
//    public static function detail($serial_no)
//    {
//        return static::get(function ($query) use ($serial_no) {
//            $query->where(compact('serial_no'));
//        });
//    }

    /**
     * 获取设备信息
     * @param $data
     * @return null|static
     * @throws \think\exception\DbException
     */
    public static function detail($data)
    {
        return static::get($data);
    }
}