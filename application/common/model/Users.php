<?php

namespace app\common\model;

use app\common\model\user\PointsLog as PointsLogModel;
use app\common\model\user\PowersLog as PowersLogModel;
use app\common\model\user\GradeLog as GradeLogModel;

/**
 * 用户模型类
 * Class User
 * @package app\common\model
 */
class Users extends BaseModel
{
    // 开启自动写入时间戳字段
    protected $autoWriteTimestamp = 'int';
    // 定义时间戳字段名
    protected $createTime = 'createtime';
    protected $updateTime = 'updatetime';

    protected $name = 'users';

    // 性别
    private $gender = ['未知', '男', '女'];

    /**
     * 关联会员等级表
     * @return \think\model\relation\BelongsTo
     */
    public function grade()
    {
        $module = self::getCalledModule() ?: 'common';
        return $this->belongsTo("app\\{$module}\\model\\user\\Grade");
    }

    /**
     * 关联收货地址表
     * @return \think\model\relation\HasMany
     */
    public function address()
    {
        return $this->hasMany('UserAddress');
    }

    /**
     * 关联收货地址表 (默认地址)
     * @return \think\model\relation\BelongsTo
     */
    public function addressDefault()
    {
        return $this->belongsTo('UserAddress', 'address_id');
    }

    /**
     * 显示性别
     * @param $value
     * @return mixed
     */
    public function getGenderAttr($value)
    {
        return $this->gender[$value];
    }

    /**
     * 获取用户信息
     * @param $where
     * @param $with
     * @return null|static
     * @throws \think\exception\DbException
     */
    public static function detail($where, $with = [])
    {
        $filter = [];
        if (is_array($where)) {
            $filter = array_merge($filter, $where);
        } else {
            $filter['id'] = (int)$where;
        }
        return static::get($filter, $with);
    }

    /**
     * 累积用户的实际消费金额
     * @param $userId
     * @param $expendMoney
     * @return int|true
     * @throws \think\Exception
     */
    public function setIncUserExpend($userId, $expendMoney)
    {
        return $this->where(['user_id' => $userId])->setInc('expend_money', $expendMoney);
    }

    /**
     * 指定会员等级下是否存在用户
     * @param $gradeId
     * @return bool
     */
    public static function checkExistByGradeId($gradeId)
    {
        $model = new static;
        return !!$model->where('grade_id', '=', (int)$gradeId)
            ->where('is_delete', '=', 0)
            ->value('user_id');
    }

    /**
     * 累积用户总消费金额
     * @param $money
     * @return int|true
     * @throws \think\Exception
     */
    public function setIncPayMoney($money, $describe)
    {
        return $this->setInc('pay_money', $money);
    }

    /**
     * 用户等级升级
     * @param $old_grade_id
     * @param $new_grade_id
     * @param $remark
     * @return bool|int|true
     * @throws \think\Exception
     */
    public function setGradeUpgrade($old_grade_id, $new_grade_id, $remark)
    {
        // 新增等级变动明细
        GradeLogModel::add([
            'users_id' => $this['user_id'],
            'old_grade_id' => $old_grade_id,
            'new_grade_id' => $new_grade_id,
            'change_type' => 20,
            'remark' => $remark,
        ]);
        return $this->save(['user_grade_id'=>$new_grade_id]);
    }

    /**
     * 累积用户实际消费的金额 (批量)
     * @param $data
     * @return array|false
     * @throws \Exception
     */
    public function onBatchIncExpendMoney($data)
    {
        foreach ($data as $userId => $expendMoney) {
            $this->where(['id' => $userId])->setInc('expend_money', $expendMoney);
        }
        return true;
    }

    /**
     * 累积用户分润金额 (批量)
     * @param $data
     * @return array|false
     * @throws \Exception
     */
    public function onBatchIncBalance($data)
    {
        foreach ($data as $userId => $balance) {
            $this->where(['id' => $userId])->setInc('balance', $balance);
        }
        return true;
    }

    /**
     * 累积用户的可用积分数量 (批量)
     * @param $data
     * @return array|false
     * @throws \Exception
     */
    public function onBatchIncPoints($data)
    {
        foreach ($data as $userId => $expendMoney) {
            $this->where(['user_id' => $userId])->setInc('points', $expendMoney);
        }
        return true;
    }

    /**
     * 累积用户的可用积分
     * @param $points
     * @param $describe
     * @return int|true
     * @throws \think\Exception
     */
    public function setIncPoints($points, $describe)
    {
        // 新增积分变动明细
        PointsLogModel::add([
            'user_id' => $this['user_id'],
            'value' => $points,
            'describe' => $describe,
        ]);
        // 更新用户可用积分
        return $this->setInc('points', $points);
    }

    /**
     * 增加用户的可用电力
     * @param $powers
     * @param $describe
     * @return int|true
     * @throws \think\Exception
     */
    public function setIncPowers($powers, $describe)
    {
        // 用户电力变动明细
        PowersLogModel::add([
            'users_id' => $this['id'],
            'value' => $powers,
            'describe' => $describe,
        ]);
        // 更新用户电力
        return $this->setInc('powers', $powers);
    }

    /**
     * 扣除用户的可用电力
     * @param $powers
     * @param $describe
     * @return int|true
     * @throws \think\Exception
     */
    public function setDecPowers($powers, $describe)
    {
        // 用户电力变动明细
        PowersLogModel::add([
            'users_id' => $this['id'],
            'value' => -$powers,
            'describe' => $describe,
        ]);
        // 更新用户电力
        return $this->setDec('powers', $powers);
    }

}
