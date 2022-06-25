<?php

namespace app\admin\model;

use think\Model;
use traits\model\SoftDelete;

class MonitorDeviceAlarm extends Model
{

    use SoftDelete;

    

    // 表名
    protected $name = 'monitor_device_alarm';
    
    // 自动写入时间戳字段
    protected $autoWriteTimestamp = 'int';

    // 定义时间戳字段名
    protected $createTime = 'createtime';
    protected $updateTime = 'updatetime';
    protected $deleteTime = 'deletetime';

    // 追加属性
    protected $append = [
        'snaptime_text',
        'check_time_text'
    ];
    

    



    public function getSnaptimeTextAttr($value, $data)
    {
        $value = $value ? $value : (isset($data['snaptime']) ? $data['snaptime'] : '');
        return is_numeric($value) ? date("Y-m-d H:i:s", $value) : $value;
    }


    public function getCheckTimeTextAttr($value, $data)
    {
        $value = $value ? $value : (isset($data['check_time']) ? $data['check_time'] : '');
        return is_numeric($value) ? date("Y-m-d H:i:s", $value) : $value;
    }

    protected function setSnaptimeAttr($value)
    {
        return $value === '' ? null : ($value && !is_numeric($value) ? strtotime($value) : $value);
    }

    protected function setCheckTimeAttr($value)
    {
        return $value === '' ? null : ($value && !is_numeric($value) ? strtotime($value) : $value);
    }


    public function users()
    {
        return $this->belongsTo('Users', 'users_id', 'id', [], 'LEFT')->setEagerlyType(0);
    }


    public function label()
    {
        return $this->belongsTo('app\admin\model\community\monitor\Label', 'monitor_labels', 'label_no', [], 'LEFT')->setEagerlyType(0);
    }


    public function point()
    {
        return $this->belongsTo('app\admin\model\community\monitor\Point', 'community_monitor_point_id', 'id', [], 'LEFT')->setEagerlyType(0);
    }


    public function community()
    {
        return $this->belongsTo('Community', 'community_id', 'id', [], 'LEFT')->setEagerlyType(0);
    }


    public function company()
    {
        return $this->belongsTo('Company', 'company_id', 'id', [], 'LEFT')->setEagerlyType(0);
    }
}
