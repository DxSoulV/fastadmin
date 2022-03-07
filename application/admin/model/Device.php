<?php

namespace app\admin\model;

use think\Model;


class Device extends Model
{

    

    

    // 表名
    protected $name = 'device';
    
    // 自动写入时间戳字段
    protected $autoWriteTimestamp = 'int';

    // 定义时间戳字段名
    protected $createTime = 'createtime';
    protected $updateTime = 'updatetime';
    protected $deleteTime = false;

    // 追加属性
    protected $append = [

    ];
    

    







    public function register()
    {
        return $this->belongsTo('app\admin\model\device\Register', 'serial_no', 'serial_no', [], 'LEFT')->setEagerlyType(0);
    }


    public function heartbeat()
    {
        return $this->belongsTo('app\admin\model\device\Heartbeat', 'serial_no', 'serial_no', [], 'LEFT')->setEagerlyType(0);
    }
}
