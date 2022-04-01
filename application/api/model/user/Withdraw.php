<?php

namespace app\api\model\user;

use app\common\exception\BaseException;
use app\common\model\user\Withdraw as WithdrawModel;
use app\common\model\Users;

/**
 * 提现明细模型
 * Class Withdraw
 * @package app\api\model\user
 */
class Withdraw extends WithdrawModel
{
    const MIN_MONEY = 1;
    /**
     * 隐藏字段
     * @var array
     */
    protected $hidden = [
        'users_id',
        'alipay_account',
        'bank_card',
        'audit_time',
        'company_id',
        'deletetime',
        'updatetime',
    ];

    /**
     * 获取用户提现明细
     * @param $user_id
     * @param int $apply_status
     * @return \think\Paginator
     * @throws \think\exception\DbException
     */
    public function getList($user_id, $apply_status = -1)
    {
        if($apply_status > -1) {
            return $this->where("users_id", "eq", $user_id)
                ->where("apply_status", "eq", $apply_status)
                ->order(['createtime' => 'desc'])
                ->paginate(15, false, [
                    'query' => \request()->request()
                ]);
        } else {
            return $this->where("users_id", "eq", $user_id)
                ->order(['createtime' => 'desc'])
                ->paginate(15, false, [
                    'query' => \request()->request()
                ]);
        }

    }

    /**
     * 提交申请
     * @param Users $user
     * @param $data
     * @return false|int
     * @throws BaseException
     */
    public function submit($user, $data)
    {
        // 数据验证
        $this->validation($user, $data);
        return $this->transaction(function () use ($user, $data) {
            // 新增申请记录
            $status = $this->save(array_merge($data, [
                'users_id' => $user['id'],
                'apply_status' => 10,
                'company_id' => self::$company_id,
            ]));
            // 冻结用户资金
            $user->freezeBalance($data['money']);
            return $status;
        });
    }

    /**
     * 数据验证
     * @param $dealer
     * @param $data
     * @throws BaseException
     */
    private function validation($user, $data)
    {
        // 最低提现佣金
        if ($data['money'] <= 0) {
            throw new BaseException(['msg' => '提现金额不正确']);
        }
        if ($user['balance'] <= 0) {
            throw new BaseException(['msg' => '当前用户没有可提现佣金']);
        }
        if ($data['money'] > $user['balance']) {
            throw new BaseException(['msg' => '提现金额不能大于可提现佣金']);
        }
        if ($data['money'] < 1) {
            throw new BaseException(['msg' => '最低提现金额为' . self::MIN_MONEY]);
        }
        if (!in_array($data['pay_type'], array_keys((new WithdrawModel)->payType))) {
            throw new BaseException(['msg' => '提现方式不正确']);
        }
        if ($data['pay_type'] == '20') {
            if (empty($data['alipay_name']) || empty($data['alipay_account'])) {
                throw new BaseException(['msg' => '请补全提现信息']);
            }
        } elseif ($data['pay_type'] == '30') {
            if (empty($data['bank_name']) || empty($data['bank_account']) || empty($data['bank_card'])) {
                throw new BaseException(['msg' => '请补全提现信息']);
            }
        }
    }

}