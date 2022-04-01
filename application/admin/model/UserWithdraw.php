<?php

namespace app\admin\model;

use app\common\model\dealer\Withdraw;
use think\Model;
use traits\model\SoftDelete;

class UserWithdraw extends Model
{
    use SoftDelete;

    // 表名
    protected $name = 'user_withdraw';
    
    // 自动写入时间戳字段
    protected $autoWriteTimestamp = 'int';

    // 定义时间戳字段名
    protected $createTime = 'createtime';
    protected $updateTime = false;
    protected $deleteTime = 'deletetime';

    // 追加属性
    protected $append = [
        'audit_time_text',
        'pay_type_text',
        'apply_status_text'
    ];

    public function getAuditTimeTextAttr($value, $data)
    {
        $value = $value ? $value : (isset($data['audit_time']) ? $data['audit_time'] : '');
        return is_numeric($value) ? date("Y-m-d H:i:s", $value) : $value;
    }

    protected function setAuditTimeAttr($value)
    {
        return $value === '' ? null : ($value && !is_numeric($value) ? strtotime($value) : $value);
    }

    public function getPayTypeTextAttr($value, $data)
    {
        $value = $value ? : $data['pay_type'];
        $list = $this->getPayTypeList();
        return isset($list[$value]) ? $list[$value] : '';
    }

    /**
     * @param \app\common\model\user\Withdraw $model
     * @return mixed
     */
    public function getPayTypeList()
    {
        return (new Withdraw)->payType;
    }

    public function getApplyStatusTextAttr($value, $data)
    {
        $value = $value ? : $data['apply_status'];
        $list = $this->getApplyStatusList();
        return isset($list[$value]) ? $list[$value] : '';
    }

    /**
     * @param \app\common\model\user\Withdraw $model
     * @return mixed
     */
    public function getApplyStatusList()
    {
        return (new Withdraw)->applyStatus;
    }

    public function users()
    {
        return $this->belongsTo('Users', 'id', 'id', [], 'LEFT')->setEagerlyType(0);
    }

    public function company()
    {
        return $this->belongsTo('Company', 'company_id', 'id', [], 'LEFT')->setEagerlyType(0);
    }
}
