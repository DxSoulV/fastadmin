<?php

namespace app\admin\model;

use think\Model;

/**
 * 4G 基站工参模型
 * 表 fa_base_station_4g，存储 4G 基站工参数据（站址、小区、覆盖、天线、空间坐标等）
 * ECI = ENBID × 256 + CellID（28bit 全球小区标识）
 */
class BaseStation4g extends Model
{

    // 表名（fa_ 前缀由 FastAdmin 自动添加）
    protected $name = 'base_station_4g';
    // 开启自动写入时间戳字段
    protected $autoWriteTimestamp = 'int';
    // 定义时间戳字段名
    protected $createTime = 'createtime';
    protected $updateTime = 'updatetime';

    // 字段类型转换
    protected $type = [
        'user_id'    => 'integer',
        'eci'        => 'integer',
        'enbid'      => 'integer',
        'cellid'     => 'integer',
        'pci'        => 'integer',
        'tac'        => 'integer',
        'earfcn'     => 'integer',
        'lng'        => 'float',
        'lat'        => 'float',
        'azimuth'    => 'float',
        'mech_tilt'  => 'float',
        'elec_tilt'  => 'float',
        'ant_height' => 'float',
    ];

    public function getStatusList()
    {
        return ['normal' => __('Normal'), 'hidden' => __('Hidden')];
    }
}
