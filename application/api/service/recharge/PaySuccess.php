<?php

namespace app\api\service\recharge;

use app\api\service\Basics;
use app\api\model\Users as UserModel;
use app\api\model\recharge\Order as OrderModel;
use app\api\model\WxappPrepayId as WxappPrepayIdModel;
use app\api\model\user\PowersLog as PowersLogModel;

use app\common\enum\OrderType as OrderTypeEnum;
use app\common\enum\order\PayType as PayTypeEnum;
use app\common\enum\user\balanceLog\Scene as SceneEnum;
use app\common\enum\recharge\order\PayStatus as PayStatusEnum;
use app\common\exception\BaseException;
use app\common\model\Wxapp;

class PaySuccess extends Basics
{
    // 订单模型
    public $model;

    // 当前用户信息
    private $user;

    /**
     * 构造函数
     * PaySuccess constructor.
     * @param $orderNo
     * @throws \think\exception\DbException
     */
    public function __construct($orderNo, $company_id = "")
    {
        // 设置company id, 避免BaseModel无法获取company id报错
        if(!empty($company_id)) {
            OrderModel::setCompanyId($company_id);
        }
        // 实例化订单模型
        var_dump($orderNo);
        $this->model = OrderModel::getPayDetail($orderNo);
        var_dump((new OrderModel)->getLastSql());
        $this->companyId = $this->model['company_id'];
        // 获取用户信息
        $this->user = UserModel::detail($this->model['users_id']);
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
            $describe =  "用户充值：{$this->model['order_no']}";
            $this->user->setIncPowers($this->model['total_powers'], $describe);
            // 更新prepay_id记录
            if ($payType == PayTypeEnum::WECHAT) {
                WxappPrepayIdModel::updatePayStatus($this->model['id'], OrderTypeEnum::RECHARGE);
            }
            return true;
        });
    }

}