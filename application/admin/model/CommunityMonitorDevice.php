<?php

namespace app\admin\model;

use think\Model;
use traits\model\SoftDelete;

class CommunityMonitorDevice extends Model
{
    use SoftDelete;

    // 表名
    protected $name = 'community_monitor_device';
    
    // 自动写入时间戳字段
    protected $autoWriteTimestamp = 'int';

    // 定义时间戳字段名
    protected $createTime = 'createtime';
    protected $updateTime = 'updatetime';
    protected $deleteTime = 'deletetime';

    // 追加属性
    protected $append = [
        'work_mode_text'
    ];

    public function getWorkModeList()
    {
        return ['10' => __('小区门禁模式'), '20' => __('入梯监控模式')];
    }

    public function getWorkModeTextAttr($value, $data)
    {
        $value = $value ? $value : $data['work_mode'];
        $list = $this->getWorkModeList();
        return isset($list[$value]) ? $list[$value] : '';
    }

    public function community()
    {
        return $this->belongsTo('Community', 'community_id', 'id', [], 'LEFT')->setEagerlyType(0);
    }

    public function point()
    {
        return $this->belongsTo('app\admin\model\community\monitor\Point', 'community_monitor_point_id', 'id', [], 'LEFT')->setEagerlyType(0);
    }

    public function company()
    {
        return $this->belongsTo('Company', 'company_id', 'id', [], 'LEFT')->setEagerlyType(0);
    }
}
