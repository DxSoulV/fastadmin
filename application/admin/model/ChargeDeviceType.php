<?php

namespace app\admin\model;

use think\Model;
use traits\model\SoftDelete;

class ChargeDeviceType extends Model
{

    use SoftDelete;

    

    // 表名
    protected $name = 'charge_device_type';
    
    // 自动写入时间戳字段
    protected $autoWriteTimestamp = 'int';

    // 定义时间戳字段名
    protected $createTime = 'createtime';
    protected $updateTime = 'updatetime';
    protected $deleteTime = 'deletetime';

    // 追加属性
    protected $append = [

    ];

    public function getDetail($id)
    {
        $data = $this->where('id', 'eq', $id)->select();
        if(empty($data)) return null;
        return $data[0];
    }

}
