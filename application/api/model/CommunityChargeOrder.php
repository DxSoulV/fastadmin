<?php

namespace app\api\model;

use app\api\model\Users as UserModel;
use app\api\service\community\charge\PaySuccess;
use app\api\service\Payment as PaymentService;
use app\api\service\order\source\Factory as OrderSourceFactory;
use app\api\service\Common;
use app\common\enum\community\charge\OrderStatus;
use app\common\model\CommunityChargeOrder as OrderModel;
use app\common\enum\OrderType as OrderTypeEnum;
use app\common\enum\order\PayType as PayTypeEnum;
use app\common\service\charge\Complete as OrderCompleteService;
use app\common\exception\BaseException;

/**
 * 订单模型
 * Class Order
 * @package app\api\model
 */
class CommunityChargeOrder extends OrderModel
{
    /**
     * 隐藏字段
     * @var array
     */
    protected $hidden = [
        'id',
        'users_id',
        'community_charge_price_id',
        'community_charge_point_id',
        'company_id',
        'deletetime',
        'updatetime',
        'point.id',
        'point.community_id',
    ];

    /**
     * 待支付订单详情
     * @param $orderNo
     * @return null|static
     * @throws \think\exception\DbException
     */
    public static function getPayDetail($orderNo)
    {
        return self::get(['order_no' => $orderNo, 'step' => OrderStatus::ORDER_SUBMITTED]);
    }

    /**
     * 订单支付事件
     * @param int $payType
     * @return bool
     * @throws \think\exception\DbException
     */
    public function onPay($payType = PayTypeEnum::WECHAT)
    {
        // 判断订单状态
        $orderSource = OrderSourceFactory::getFactory($this['order_source']);
        if (!$orderSource->checkOrderStatusOnPay($this)) {
            $this->error = $orderSource->getError();
            return false;
        }
        // 余额支付
        if ($payType == PayTypeEnum::BALANCE) {
            return $this->onPaymentByBalance($this['order_no']);
        }
        return true;
    }

    /**
     * 构建支付请求的参数
     * @param $user
     * @param $order
     * @param $payType
     * @return array
     * @throws BaseException
     * @throws \think\exception\DbException
     */
    public function onOrderPayment($user, $order, $payType)
    {
        if ($payType == PayTypeEnum::WECHAT) {
            return $this->onPaymentByWechat($user, $order);
        }
        return [];
    }

    /**
     * 构建微信支付请求
     * @param $user
     * @param $order
     * @return array
     * @throws BaseException
     * @throws \think\exception\DbException
     */
    protected function onPaymentByWechat($user, $order)
    {
        return PaymentService::wechat(
            $user,
            $order['order_id'],
            $order['order_no'],
            $order['pay_price'],
            OrderTypeEnum::MASTER
        );
    }

    /**
     * 余额支付标记订单已支付
     * @param $orderNo
     * @return bool
     * @throws \think\exception\DbException
     */
    public function onPaymentByBalance($orderNo)
    {
        // 获取订单详情
        $PaySuccess = new PaySuccess($orderNo);
        // 发起余额支付
        $status = $PaySuccess->onPaySuccess(PayTypeEnum::BALANCE);
        if (!$status) {
            $this->error = $PaySuccess->getError();
        }
        return $status;
    }

    /**
     * 用户中心订单列表
     * @param $user_id
     * @param string $type
     * @return \think\Paginator
     * @throws \think\exception\DbException
     */
    public function getList($user_id, $type = 'all')
    {
        // 筛选条件
        $filter = [];
        // 订单数据类型
        switch ($type) {
            case 'all':
            default:
                break;
            case 'pending':
                $filter['step'] = ['IN', implode(",", [OrderStatus::ORDER_SUBMITTED, OrderStatus::ORDER_PAID, OrderStatus::ORDER_CHARGING])];
                break;
            case 'paid';
                $filter['step'] = OrderStatus::ORDER_PAID;
                break;
            case 'settled';
                $filter['step'] = OrderStatus::ORDER_SETTLED;
                break;
        }
        return $this->with(['point'])
            ->where('users_id', '=', $user_id)
            ->where($filter)
            ->order(['createtime' => 'desc'])
            ->paginate(15, false, [
                'query' => \request()->request()
            ]);
    }

    /**
     * @param Users $user
     * @param $charge_time
     * @return false|mixed
     */
    public function settle($user, $charge_time)
    {
        // 验证订单是否合法
        // 条件1: 订单必须充电中
        // 条件2: 订单必须未收货
        if ($this['step'] != OrderStatus::ORDER_CHARGING) {
            $this->error = '该订单不合法';
            return false;
        }
        return $this->transaction(function () use ($user, $charge_time) {
            // 计算结算信息
            $settlePowerNum = $this['power_num'];
            if($this['charge_times'] > $charge_time) {
                $settlePowerNum = Common::powerNumCalc($charge_time, $this['charge_time_unit'], $this['charge_price_unit']);
                $settlePowerNum = round($settlePowerNum * $this['discount'], 2);
            }
            // 更新订单状态
            $status = $this->save([
                'step' => OrderStatus::ORDER_SETTLED,
                'settle_charge_times' => $charge_time,
                'settle_power_num' => $settlePowerNum,
                'settle_time' => time(),
            ]);
            // 执行订单完成后的操作 - 分润
            $OrderCompleteService = new OrderCompleteService(OrderTypeEnum::CHARGE);
            $OrderCompleteService->complete([$this], $user);
            return $status;
        });
    }

    /**
     * @param Users $user
     * @param $charge_energy
     * @param $ele_cost
     * @param $service_cost
     * @return false|mixed
     */
    public function carsettle($user, $charge_energy, $ele_cost, $service_cost)
    {
        // 验证订单是否合法
        // 条件1: 订单必须充电中
        // 条件2: 订单必须未收货
        if ($this['step'] != OrderStatus::ORDER_CHARGING) {
            $this->error = '该订单不合法';
            return false;
        }
        return $this->transaction(function () use ($user, $charge_energy, $ele_cost, $service_cost) {
            // 计算结算信息
            $settlePowerNum = $this['power_num'];
            if($this['charge_powers'] > $charge_energy) {
                $settlePowerNum = Common::carPowerNumCalc($charge_energy, json_decode($this['charge_price_list'], true));
                $settlePowerNum = round($settlePowerNum * $this['discount'], 2);
            }
            $deviceCost = bcadd($ele_cost, $service_cost, 2);
            if(bccomp($settlePowerNum, $deviceCost, 2) == 1)
            {
                $settlePowerNum = $deviceCost;
            }
            // 更新订单状态
            $status = $this->save([
                'step' => OrderStatus::ORDER_SETTLED,
                'settle_charge_powers' => $charge_energy,
                'settle_power_num' => $settlePowerNum,
                'settle_time' => time(),
            ]);
            // 执行订单完成后的操作 - 分润
            $OrderCompleteService = new OrderCompleteService(OrderTypeEnum::CHARGE);
            $OrderCompleteService->complete([$this], $user);
            return $status;
        });
    }

    /**
     * 取消订单
     * @param UserModel $user
     * @return bool|mixed
     */
    public function cancel($user)
    {
        if ($this['step'] == OrderStatus::ORDER_CHARGING) {
            $this->error = '充电中订单不可取消';
            return false;
        } else if($this['step'] == OrderStatus::ORDER_SETTLED) {
            $this->error = '已结算订单不可取消';
            return false;
        }
        // 订单取消事件
        return $this->transaction(function () use ($user) {
            // 订单是否已支付
            $isPay = $this['step'] == OrderStatus::ORDER_PAID;
            // 未付款的订单
            if ($isPay) {
                // 回退用户电力
                $describe = "订单取消：{$this['order_no']}";
                $user->setIncPowers($this['power_num'], $describe);
            }
            // 更新订单状态
            return $this->save(['step' => OrderStatus::ORDER_CANCELED]);
        });
    }

    /**
     * 获取订单总数
     * @param $user
     * @param string $type
     * @return int|string
     * @throws \think\Exception
     */
    public function getCount($user, $type = 'all')
    {
        if ($user === false) {
            return false;
        }
        // 筛选条件
        $filter = [];
        // 订单数据类型
        switch ($type) {
            case 'all':
                break;
            case 'paid';
                $filter['step'] = OrderStatus::ORDER_PAID;
                break;
            case 'settled';
                $filter['step'] = OrderStatus::ORDER_SETTLED;
        }
        return $this->where('users_id', '=', $user['user_id'])
            ->where($filter)
            ->count();
    }

    /**
     * 订单详情
     * @param $order_id
     * @param null $user_id
     * @return null|static
     * @throws BaseException
     * @throws \think\exception\DbException
     */
    public static function getUserOrderDetail($order_id, $user_id)
    {
        if (!$order = self::get([
            'id' => $order_id,
            'users_id' => $user_id,
        ])
        ) {
            throw new BaseException(['msg' => '订单不存在']);
        }
        return $order;
    }

    /**
     * 订单详情
     * @param $order_no
     * @param null $user_id
     * @return null|static
     * @throws BaseException
     * @throws \think\exception\DbException
     */
    public static function getUserOrderDetailByOrderNo($order_no, $user_id)
    {
        if (!$order = self::get([
            'users_id' => $user_id,
            'order_no' => $order_no,
        ])
        ) {
            throw new BaseException(['msg' => '订单不存在']);
        }
        return $order;
    }

    /**
     * 订单详情
     * @param $order_no
     * @param $serial_no
     * @return null|static
     * @throws BaseException
     * @throws \think\exception\DbException
     */
    public static function getOrderDetailByOrderNo($order_no, $serial_no)
    {
        if (!$order = self::get([
            'order_no' => $order_no,
            'serial_no' => $serial_no
        ])
        ) {
            throw new BaseException(['msg' => '订单不存在']);
        }
        return $order;
    }

    /**
     * 当前订单是否允许申请售后
     * @return bool
     */
    public function isAllowRefund()
    {
        // 必须是已发货的订单
        if ($this['delivery_status']['value'] != 20) {
            return false;
        }
        // 允许申请售后期限(天)
        $refundDays = SettingModel::getItem('trade')['order']['refund_days'];
        // 不允许售后
        if ($refundDays == 0) {
            return false;
        }
        // 当前时间超出允许申请售后期限
        if (
            $this['receipt_status'] == 20
            && time() > ($this['receipt_time'] + ((int)$refundDays * 86400))
        ) {
            return false;
        }
        return true;
    }

    /**
     * 设置错误信息
     * @param $error
     */
    protected function setError($error)
    {
        empty($this->error) && $this->error = $error;
    }

    /**
     * 是否存在错误
     * @return bool
     */
    public function hasError()
    {
        return !empty($this->error);
    }

}
