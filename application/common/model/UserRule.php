<?php

namespace app\common\model;

use think\Cache;
use think\Model;

class UserRule extends Model
{

    // 自动写入时间戳字段
    protected $autoWriteTimestamp = 'int';
    // 定义时间戳字段名
    protected $createTime = 'createtime';
    protected $updateTime = 'updatetime';
    
    protected static function init()
    {
        self::afterWrite(function ($row) {
            Cache::rm('__menu__');
        });
    }
    
    public function getTitleAttr($value, $data)
    {
        return __($value);
    }
    
}
