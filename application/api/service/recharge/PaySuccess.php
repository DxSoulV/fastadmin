<?php

namespace app\api\service\recharge;

use app\api\service\Basics;
use app\api\model\Users as UserModel;
use app\api\model\UserGrade as UserGradeModel;
use app\api\model\recharge\Order as OrderModel;
use app\api\model\WxappPrepayId as WxappPrepayIdModel;

use app\common\enum\OrderType as OrderTypeEnum;
use app\common\enum\order\PayType as PayTypeEnum;
use app\common\enum\recharge\order\PayStatus as PayStatusEnum;

class PaySuccess extends Basics
{
    // 订单模型
    public $model;

    // 当前用户信息
    private $user;

    // 会员等级列表
    private $gradeList;

    /**
     * 构造函数
     * PaySuccess constructor.
     * @param $orderNo
     * @throws \think\exception\DbException
     */
    public function __construct($orderNo)
    {
        // 实例化订单模型
        $this->model = OrderModel::getPayDetail($orderNo);
        $this->companyId = $this->model['company_id'];
        // 获取用户信息
        $this->user = UserModel::detail($this->model['users_id']);
        // 获取grade信息
        $this->gradeList = UserGradeModel::lists();
    }

    /**
     * 获取订单详情
     * @return OrderModel|null
     */
    public function getOrderInfo()
    {
        return $this->model;
    }

    /**
     * 订单支付成功业务处理
     * @param int $payType 支付类型
     * @param array $payData 支付回调数据
     * @return bool
     */
    public function onPaySuccess($payType, $payData)
    {
        return $this->model->transaction(function () use ($payType, $payData) {
            // 更新订单状态
            $this->model->save([
                'pay_status' => PayStatusEnum::SUCCESS,
                'tran_id' => $payData['transaction_id'],
                'tran_time' => time()
            ]);
            // 累积用户余额并记录用户余额变动明细
            $describe = "用户充值：{$this->model['order_no']}";
            $this->user->setIncPowers($this->model['total_powers'], $describe);
            $this->user->setIncPayMoney($this->model['recharge_amount'], $describe);
            // 更新用户grade等级
            foreach ($this->gradeList as $value) {
                if(bccomp($this->user['pay_money'], $value['pay_money'], 2)>-1 && $this->user['user_grade_id']!=$value['id']) {
                    $remark = "用户累计充值：{$this->user['pay_money']} 从原{$this->user['user_grade_id']}等级升级为新{$value['id']}";
                    $this->user->setGradeUpgrade($this->user['user_grade_id'], $value['id'], $remark);
                }
            }
            // 更新prepay_id记录
            if ($payType == PayTypeEnum::WECHAT) {
                WxappPrepayIdModel::updatePayStatus($this->model['id'], OrderTypeEnum::RECHARGE);
            }
            return true;
        });
    }

}