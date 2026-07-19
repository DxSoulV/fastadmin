<?php

namespace app\common\model;

use think\Model;

/**
 * 测速记录模型
 * 表 fa_speed_test_record，存储用户上报的网速测试记录
 * 字段与 Android SpeedTestRecord Entity 严格对齐
 */
class SpeedTestRecord extends Model
{

    // 表名（fa_ 前缀由 FastAdmin 自动添加）
    protected $name = 'speed_test_record';
    // 开启自动写入时间戳字段
    protected $autoWriteTimestamp = 'int';
    // 定义时间戳字段名（仅 createtime，无 updatetime）
    protected $createTime = 'createtime';
    protected $updateTime = '';

    // 字段类型转换
    protected $type = [
        'user_id'          => 'integer',
        'local_id'         => 'integer',
        'test_time'        => 'integer',
        'enb_id_or_gnb_id' => 'integer',
        'cell_id'          => 'integer',
        'rsrp'             => 'integer',
        'rsrq'             => 'integer',
        'rssi'             => 'integer',
        'sinr'             => 'float',
        'latency'          => 'float',
        'jitter'           => 'float',
        'dl_rate'          => 'float',
        'ul_rate'          => 'float',
        'dl_rate_max'      => 'float',
        'ul_rate_max'      => 'float',
    ];
}
