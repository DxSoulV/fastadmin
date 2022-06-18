<?php

namespace app\common\model\monitor;

use app\common\model\BaseModel;

/**
 * 告警日志模型
 * Class AlarmLog
 * @package app\common\model\monitor
 */
class AlarmLog extends BaseModel
{
    // 自动写入时间戳字段
    protected $autoWriteTimestamp = 'int';
    // 定义时间戳字段名
    protected $createTime = 'createtime';
    protected $updateTime = 'updatetime';
    // 表
//    protected $name = 'monitor_alarm_log';
    protected $name = 'monitor_device_alarm';

    /**
     * 新增记录
     * @param $data
     */
    public static function add($data)
    {
        $model = new static;
        $model->save($data);
    }

}