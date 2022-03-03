<?php

namespace app\admin\model;

use think\Model;

class DealerSetting extends Model
{
    // 表名
    protected $name = 'dealer_setting';
    
    // 自动写入时间戳字段
    protected $autoWriteTimestamp = 'int';

    // 定义时间戳字段名
    protected $createTime = 'createtime';
    protected $updateTime = 'updatetime';
    protected $deleteTime = false;

    // 追加属性
    protected $append = [
        'become_cond_text'
    ];

    public function getBecomeCondList()
    {
        return ['10' => __('需后台审核'), '20' => __('无需审核')];
    }

    public function getBecomeCondTextAttr($value, $data)
    {
        $value = $value ? $value : $data['become_cond'];
        $list = $this->getBecomeCondList();
        return isset($list[$value]) ? $list[$value] : '';
    }

    public function company()
    {
        return $this->belongsTo('Company', 'company_id', 'id', [], 'LEFT')->setEagerlyType(0);
    }
}
