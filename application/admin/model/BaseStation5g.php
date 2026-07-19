<?php

namespace app\admin\model;

use think\Model;

/**
 * 5G 基站工参模型
 * 表 fa_base_station_5g，存储 5G 基站工参数据
 * NCI = GNBID × 4096 + CellID（36bit 全球小区标识，最大 68719476735，必须 bigint unsigned）
 * 注意：nci 字段以字符串形式处理避免精度丢失
 */
class BaseStation5g extends Model
{

    // 表名（fa_ 前缀由 FastAdmin 自动添加）
    protected $name = 'base_station_5g';
    // 开启自动写入时间戳字段
    protected $autoWriteTimestamp = 'int';
    // 定义时间戳字段名
    protected $createTime = 'createtime';
    protected $updateTime = 'updatetime';

    // 字段类型转换（nci 保持 string 类型避免精度丢失）
    protected $type = [
        'user_id'   => 'integer',
        'gnbid'     => 'integer',
        'cellid'    => 'integer',
        'pci'       => 'integer',
        'tac'       => 'integer',
        'arfcn_ssb' => 'integer',
        'gscn'      => 'integer',
        'arfcn'     => 'integer',
        'nci'       => 'string',
        'lng'       => 'float',
        'lat'       => 'float',
    ];

    public function getStatusList()
    {
        return ['normal' => __('Normal'), 'hidden' => __('Hidden')];
    }
}
