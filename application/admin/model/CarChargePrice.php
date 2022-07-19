<?php

namespace app\admin\model;

use think\Model;
use traits\model\SoftDelete;

class CarChargePrice extends Model
{

    use SoftDelete;

    

    // 表名
    protected $name = 'community_car_charge_price';
    
    // 自动写入时间戳字段
    protected $autoWriteTimestamp = 'int';

    // 定义时间戳字段名
    protected $createTime = 'createtime';
    protected $updateTime = 'updatetime';
    protected $deleteTime = 'deletetime';

    // 追加属性
    protected $append = [

    ];

    public function company()
    {
        return $this->belongsTo('Company', 'company_id', 'id', [], 'LEFT')->setEagerlyType(0);
    }

    public function getDetail($id)
    {
        $data = $this->where('id', 'eq', $id)->select();
        if(empty($data)) return null;
        return $data[0];
    }
}
