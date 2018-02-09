<?php

namespace app\common\model;

use think\Model;

class Attachment extends Model
{

    // 开启自动写入时间戳字段
    protected $autoWriteTimestamp = 'int';
    // 定义时间戳字段名
    protected $createTime = 'createtime';
    protected $updateTime = 'updatetime';
    // 定义字段类型
    protected $type = [
    ];

    protected function base(&$query){
        if(\think\Session::has("user_site_id")) {
            $query->where(['site_id' =>\think\Session::get("user_site_id")]);
        }
    }

    public function sites()
    {
        return $this->belongsTo('Sites', 'site_id','id')->field('id,name');
    }

    public function setUploadtimeAttr($value)
    {
        return strtotime($value);
    }

}
