<?php

namespace app\admin\model;

use think\Model;

class Travelnotes extends Model
{
    // 表名
    protected $name = 'travelnotes';
    
    // 自动写入时间戳字段
    protected $autoWriteTimestamp = false;

    // 定义时间戳字段名
    protected $createTime = false;
    protected $updateTime = false;
    
    // 追加属性
    protected $append = [
        'create_time_text',
        'star_text'
    ];
    

    
    public function getStarList()
    {
        return ['1' => __('Star 1'),'2' => __('Star 2'),'3' => __('Star 3'),'4' => __('Star 4'),'5' => __('Star 5')];
    }     


    public function getCreateTimeTextAttr($value, $data)
    {
        $value = $value ? $value : $data['create_time'];
        return is_numeric($value) ? date("Y-m-d H:i:s", $value) : $value;
    }


    public function getStarTextAttr($value, $data)
    {        
        $value = $value ? $value : $data['star'];
        $list = $this->getStarList();
        return isset($list[$value]) ? $list[$value] : '';
    }

    protected function setCreateTimeAttr($value)
    {
        return $value && !is_numeric($value) ? strtotime($value) : $value;
    }


}
