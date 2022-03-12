<?php

namespace app\admin\model;

use think\Model;
use traits\model\SoftDelete;

class ChargeDevice extends Model
{
    use SoftDelete;
    // 表名
    protected $name = 'charge_device';
    
    // 自动写入时间戳字段
    protected $autoWriteTimestamp = 'int';

    // 定义时间戳字段名
    protected $createTime = 'createtime';
    protected $updateTime = 'updatetime';
    protected $deleteTime = false;

    // 追加属性
    protected $append = [
        'device_mode_text',
        'is_delete_text'
    ];

    public function getDeviceModeList()
    {
        return ['10' => __('单机模式'), '20' => __('主从模式')];
    }

    public function getDeviceModeTextAttr($value, $data)
    {
        $value = $value ? $value : $data['device_mode'];
        $list = $this->getDeviceModeList();
        return isset($list[$value]) ? $list[$value] : '';
    }

    public function getIsDeleteList()
    {
        return ['0' => __('未删除'), '1' => __('已删除')];
    }

    public function getIsDeleteTextAttr($value, $data)
    {
        $value = $value ? $value : $data['is_delete'];
        $list = $this->getIsDeleteList();
        return isset($list[$value]) ? $list[$value] : '';
    }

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
        return $this->belongsTo('app\admin\model\community\Point', 'community_charge_point_id', 'id', [], 'LEFT')->setEagerlyType(0);
    }

    public function company()
    {
        return $this->belongsTo('Company', 'company_id', 'id', [], 'LEFT')->setEagerlyType(0);
    }
}
