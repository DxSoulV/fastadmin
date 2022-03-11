<?php

namespace app\admin\model;

use think\Model;
use traits\model\SoftDelete;


class Company extends Model
{
    use SoftDelete;

    // 表名
    protected $name = 'company';
    
    // 自动写入时间戳字段
    protected $autoWriteTimestamp = 'int';

    // 定义时间戳字段名
    protected $createTime = 'createtime';
    protected $updateTime = 'updatetime';
    protected $deleteTime = false;

    // 追加属性
    protected $append = [

    ];

}
