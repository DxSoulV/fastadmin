<?php

namespace app\admin\model;

use think\Model;
use traits\model\SoftDelete;

class CommunityChargeDevice extends Model
{

    use SoftDelete;

    

    // 表名
    protected $name = 'community_charge_device';
    
    // 自动写入时间戳字段
    protected $autoWriteTimestamp = 'int';

    // 定义时间戳字段名
    protected $createTime = 'createtime';
    protected $updateTime = 'updatetime';
    protected $deleteTime = 'deletetime';

    // 追加属性
    protected $append = [

    ];
    

    







    public function heartbeat()
    {
        return $this->belongsTo('app\admin\model\device\Heartbeat', 'serial_no', 'serial_no', [], 'LEFT')->setEagerlyType(0);
    }


    public function community()
    {
        return $this->belongsTo('Community', 'community_id', 'id', [], 'LEFT')->setEagerlyType(0);
    }


    public function point()
    {
        return $this->belongsTo('app\admin\model\community\charge\Point', 'community_charge_point_id', 'id', [], 'LEFT')->setEagerlyType(0);
    }


    public function company()
    {
        return $this->belongsTo('Company', 'company_id', 'id', [], 'LEFT')->setEagerlyType(0);
    }
}
