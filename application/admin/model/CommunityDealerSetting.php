<?php

namespace app\admin\model;

use think\Model;
use traits\model\SoftDelete;


class CommunityDealerSetting extends Model
{
    use SoftDelete;

    // 表名
    protected $name = 'community_dealer_setting';
    
    // 自动写入时间戳字段
    protected $autoWriteTimestamp = 'int';

    // 定义时间戳字段名
    protected $createTime = 'createtime';
    protected $updateTime = 'updatetime';
    protected $deleteTime = false;

    // 追加属性
    protected $append = [
        'partner_num_text',
        'first_partner_type_text',
        'second_partner_type_text',
        'third_partner_type_text',
        'fourth_partner_type_text',
        'fifth_partner_type_text'
    ];

    public function getPartnerNumList()
    {
        return ['1' => __('1人'), '2' => __('2人'), '3' => __('3人'), '4' => __('4人'), '5' => __('5人')];
    }

    public function getPartnerNumTextAttr($value, $data)
    {
        $value = $value ? $value : $data['partner_num'];
        $list = $this->getPartnerNumList();
        return isset($list[$value]) ? $list[$value] : '';
    }

    public function getPartnerTypeList()
    {
        return ['10' => __('后台用户账号'), '20' => __('小程序用户账号')];
    }

    public function getFirstPartnerTypeTextAttr($value, $data)
    {
        $value = $value ? $value : $data['first_partner_type'];
        $list = $this->getPartnerTypeList();
        return isset($list[$value]) ? $list[$value] : '';
    }

    public function getSecondPartnerTypeTextAttr($value, $data)
    {
        $value = $value ? $value : $data['second_partner_type'];
        $list = $this->getPartnerTypeList();
        return isset($list[$value]) ? $list[$value] : '';
    }

    public function getThirdPartnerTypeTextAttr($value, $data)
    {
        $value = $value ? $value : $data['third_partner_type'];
        $list = $this->getPartnerTypeList();
        return isset($list[$value]) ? $list[$value] : '';
    }

    public function getFourthPartnerTypeTextAttr($value, $data)
    {
        $value = $value ? $value : $data['fourth_partner_type'];
        $list = $this->getPartnerTypeList();
        return isset($list[$value]) ? $list[$value] : '';
    }

    public function getFifthPartnerTypeTextAttr($value, $data)
    {
        $value = $value ? $value : $data['fifth_partner_type'];
        $list = $this->getPartnerTypeList();
        return isset($list[$value]) ? $list[$value] : '';
    }

    public function company()
    {
        return $this->belongsTo('Company', 'company_id', 'id', [], 'LEFT')->setEagerlyType(0);
    }

    public function community()
    {
        return $this->belongsTo('Community', 'community_id', 'id', [], 'LEFT')->setEagerlyType(0);
    }

    public function admin()
    {
        return $this->belongsTo('Admin', 'first_partner_admin_id', 'id', [], 'LEFT')->setEagerlyType(0);
    }

    public function admin_two()
    {
        return $this->belongsTo('Admin', 'second_partner_admin_id', 'id', [], 'LEFT')->setEagerlyType(0);
    }

    public function admin_three()
    {
        return $this->belongsTo('Admin', 'third_partner_admin_id', 'id', [], 'LEFT')->setEagerlyType(0);
    }

    public function admin_four()
    {
        return $this->belongsTo('Admin', 'fourth_partner_admin_id', 'id', [], 'LEFT')->setEagerlyType(0);
    }

    public function admin_five()
    {
        return $this->belongsTo('Admin', 'fifth_partner_admin_id', 'id', [], 'LEFT')->setEagerlyType(0);
    }

    public function users()
    {
        return $this->belongsTo('Users', 'first_partner_users_id', 'id', [], 'LEFT')->setEagerlyType(0);
    }

    public function users_two()
    {
        return $this->belongsTo('Users', 'second_partner_users_id', 'id', [], 'LEFT')->setEagerlyType(0);
    }

    public function users_three()
    {
        return $this->belongsTo('Users', 'third_partner_users_id', 'id', [], 'LEFT')->setEagerlyType(0);
    }

    public function users_four()
    {
        return $this->belongsTo('Users', 'fourth_partner_users_id', 'id', [], 'LEFT')->setEagerlyType(0);
    }

    public function users_five()
    {
        return $this->belongsTo('Users', 'fifth_partner_users_id', 'id', [], 'LEFT')->setEagerlyType(0);
    }
}
