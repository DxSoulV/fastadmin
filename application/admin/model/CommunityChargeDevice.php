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
        'device_mode_text'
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

    public function getSetTypeList()
    {
        return ['' => __('请选择'), '10' => __('修改设备IP域名'), '20' => __('设备参数设置1'), '30' => __('设备参数设置2')];
    }

    public function getEnvList()
    {
        return ['' => __('请选择'), '10' => __('开发环境'), '20' => __('测试环境'), '30' => __('生产环境'), '40' => __('第三方服务器')];
    }

    public function heartbeat()
    {
        return $this->belongsTo('app\admin\model\device\ChargeHeartbeat', 'serial_no', 'serial_no', [], 'LEFT')->setEagerlyType(0);
    }

    public function type()
    {
        return $this->belongsTo('app\admin\model\device\Type', 'charge_device_type_id', 'id', [], 'LEFT')->setEagerlyType(0);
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
