<?php

namespace app\common\model;

use think\Model;

/**
 * 卫星打点记录模型
 * 表 fa_gps_record，存储用户上报的卫星打点（位置标记）记录
 * 字段与 Android GpsRecord Entity 严格对齐
 */
class GpsRecord extends Model
{

    // 表名（fa_ 前缀由 FastAdmin 自动添加）
    protected $name = 'gps_record';
    // 开启自动写入时间戳字段
    protected $autoWriteTimestamp = 'int';
    // 定义时间戳字段名（仅 createtime，无 updatetime）
    protected $createTime = 'createtime';
    protected $updateTime = '';

    // 字段类型转换
    protected $type = [
        'user_id'     => 'integer',
        'local_id'    => 'integer',
        'record_time' => 'integer',
        'latitude'    => 'float',
        'longitude'   => 'float',
        'altitude'    => 'float',
    ];
}
