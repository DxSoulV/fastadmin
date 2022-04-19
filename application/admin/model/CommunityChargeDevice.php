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
        return ['change.ip' => __('修改设备IP域名'), 'para1.set' => __('设备参数设置1'), 'para2.set' => __('设备参数设置2')];
    }

    public function getEnvList()
    {
        return ['dev' => __('开发环境'), 'stage' => __('测试环境'), 'prod' => __('生产环境')];
    }

    public function heartbeat()
    {
        return $this->belongsTo('app\admin\model\device\ChargeHeartbeat', 'serial_no', 'serial_no', [], 'LEFT')->setEagerlyType(0);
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
