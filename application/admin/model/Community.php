<?php

namespace app\admin\model;

use think\Model;
use traits\model\SoftDelete;


class Community extends Model
{
    use SoftDelete;

    // 表名
    protected $name = 'community';
    
    // 自动写入时间戳字段
    protected $autoWriteTimestamp = 'int';

    // 定义时间戳字段名
    protected $createTime = 'createtime';
    protected $updateTime = 'updatetime';
    protected $deleteTime = false;

    // 追加属性
    protected $append = [

    ];

    public function company()
    {
        return $this->belongsTo('Company', 'company_id', 'id', [], 'LEFT')->setEagerlyType(0);
    }

    public function price()
    {
        return $this->belongsTo('app\admin\model\community\charge\Price', 'community_charge_price_id', 'id', [], 'LEFT')->setEagerlyType(0);
    }

    public function carprice()
    {
        return $this->belongsTo('app\admin\model\community\charge\CarPrice', 'community_car_charge_price_id', 'id', [], 'LEFT')->setEagerlyType(0);
    }

    public function getCompanyId($community_id)
    {
        $company_ids = $this->where('id', 'eq', $community_id)->column('company_id');
        return $company_ids[0];
    }
}
