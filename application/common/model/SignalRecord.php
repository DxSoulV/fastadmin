<?php

namespace app\common\model;

use think\Model;

/**
 * 信号采集记录模型
 * 表 fa_signal_record，存储 Android 端每秒采集的信号数据
 * 默认不开启自动上报，需用户在 App 中手动开启后才会同步数据
 */
class SignalRecord extends Model
{

    // 表名（fa_ 前缀由 FastAdmin 自动添加）
    protected $name = 'signal_record';
    // 开启自动写入时间戳字段
    protected $autoWriteTimestamp = 'int';
    // 定义时间戳字段名（仅 createtime，无 updatetime）
    protected $createTime = 'createtime';
    protected $updateTime = '';

    // 字段类型转换
    protected $type = [
        'user_id'   => 'integer',
        'local_id'  => 'integer',
        'timestamp' => 'integer',
        'tac'       => 'integer',
        'pci'       => 'integer',
        'enb_id'    => 'integer',
        'gnb_id'    => 'integer',
        'cell_id'   => 'integer',
        'rsrp'      => 'integer',
        'rsrq'      => 'integer',
        'rssi'      => 'integer',
        'earfcn'    => 'integer',
        'slot'      => 'integer',
        'sinr'      => 'float',
        'latitude'  => 'float',
        'longitude' => 'float',
    ];
}
