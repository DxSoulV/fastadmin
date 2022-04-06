<?php

namespace app\api\controller\user;

use app\api\model\CommunityChargeOrder as OrderModel;
use app\api\model\Setting as SettingModel;
use app\common\controller\Api;
use app\common\enum\community\charge\OrderStatus;
use app\common\enum\OrderType as OrderTypeEnum;
use app\common\enum\order\PayType as PayTypeEnum;
use app\common\service\charge\Device as DeviceService;
use app\common\service\Message as MessageService;
use app\common\service\qrcode\Extract as ExtractQRcode;

/**
 * 用户订单管理
 * Class Order
 * @package app\api\controller\user
 */
class Order extends Api
{
    /* @var \app\api\model\User $user */
    private $user;

    /**
     * 构造方法
     * @throws \app\common\exception\BaseException
     * @throws \think\exception\DbException
     */
    public function _initialize()
    {
        parent::_initialize();
        $this->user = $this->getUser();   // 用户信息
    }

    /**
     * 我的订单列表
     * @param $dataType
     * @return array
     * @throws \think\exception\DbException
     */
    public function lists($dataType)
    {
        $model = new OrderModel;
        $list = $model->getList($this->user['id'], $dataType);
        return $this->renderSuccess(compact('list'));
    }

    /**
     * 订单详情信息
     * @param $order_id
     * @return array
     * @throws \app\common\exception\BaseException
     * @throws \think\exception\DbException
     */
    public function detail($order_id)
    {
        // 订单详情
        $model = OrderModel::getUserOrderDetail($order_id, $this->user['user_id']);
        // 该订单是否允许申请售后
        $model['isAllowRefund'] = $model->isAllowRefund();
        return $this->renderSuccess([
            'order' => $model,  // 订单详情
            'setting' => [
                // 积分名称
                'points_name' => SettingModel::getPointsName(),
            ],
        ]);
    }

    /**
     * 获取物流信息
     * @param $order_id
     * @return array
     * @throws \app\common\exception\BaseException
     * @throws \think\exception\DbException
     */
    public function express($order_id)
    {
        // 订单信息
        $order = OrderModel::getUserOrderDetail($order_id, $this->user['user_id']);
        if (!$order['express_no']) {
            return $this->renderError('没有物流信息');
        }
        // 获取物流信息
        /* @var \app\store\model\Express $model */
        $model = $order['express'];
        $express = $model->dynamic($model['express_name'], $model['express_code'], $order['express_no']);
        if ($express === false) {
            return $this->renderError($model->getError());
        }
        return $this->renderSuccess(compact('express'));
    }

    /**
     * 取消订单
     * @param $order_id
     * @return array
     * @throws \Exception
     * @throws \app\common\exception\BaseException
     * @throws \think\exception\DbException
     */
    public function cancel($order_id)
    {
        $model = OrderModel::getUserOrderDetail($order_id, $this->user['id']);
        if ($model->cancel($this->user)) {
            return $this->renderSuccess($model->getError() ?: '订单取消成功');
        }
        return $this->error($model->getError() ?: '订单取消失败');
    }

    /**
     * 开始充电
     * @param $order_no
     * @return array|void
     * @throws \app\common\exception\BaseException
     * @throws \think\Exception
     * @throws \think\exception\DbException
     */
    public function charge($order_no)
    {
        $model = OrderModel::getUserOrderDetailByOrderNo($order_no, $this->user['id']);
        // 检查订单状态
        if($model['step'] != OrderStatus::ORDER_PAID) {
            return $this->error("订单状态已变更", $model->toArray(), -9);
        }
        // 给设备发送充电指令
        $deviceService = new DeviceService;
        if($deviceService->charge($model)) {
            // 更新订单状态
            $save['step'] = OrderStatus::ORDER_CHARGING;
            $save['start_time'] = time();
            $status = $model->save($save);
            if($status) {
                return $this->renderSuccess($model->toArray());
            } else {
                return $this->error("充电启动成功，订单状态更新失败：" . $model->getError());
            }
        } else {
            return $this->error($deviceService->getMessage());
        }
    }

    /**
     * 充电订单结算
     * @param $order_no
     * @param $charge_time
     * @return array
     * @throws \app\common\exception\BaseException
     * @throws \think\exception\DbException
     * @throws \think\Exception
     */
    public function complete($order_no)
    {
        $model = OrderModel::getUserOrderDetailByOrderNo($order_no, $this->user['id']);
        // 检查订单状态
        if($model['step'] != OrderStatus::ORDER_CHARGING) {
            return $this->error("订单状态已变更", $model->toArray(), -9);
        }
        // 给设备发结束充电指令
        $deviceService = new DeviceService;
        if($deviceService->stop($model)) {
            $charge_time = ceil((time() - $model['start_time']) / 60);
            if ($model->settle($this->user, $charge_time)) {
                return $this->renderSuccess();
            }
            return $this->error($model->getError());
        } else {
            return $this->error($deviceService->getMessage());
        }
    }

    /**
     * 确认收货
     * @param $order_id
     * @return array
     * @throws \app\common\exception\BaseException
     * @throws \think\exception\DbException
     */
    public function receipt($order_id)
    {
        $model = OrderModel::getUserOrderDetail($order_id, $this->user['id']);
        if ($model->receipt()) {
            return $this->renderSuccess();
        }
        return $this->renderError($model->getError());
    }

    /**
     * 立即支付
     * @param int $order_id 订单id
     * @param int $payType 支付方式
     * @return array
     * @throws \app\common\exception\BaseException
     * @throws \think\Exception
     * @throws \think\exception\DbException
     */
    public function pay($order_id, $payType = PayTypeEnum::WECHAT)
    {
        // 获取订单详情
        $model = OrderModel::getUserOrderDetail($order_id, $this->user['user_id']);
        // 订单支付事件
        if (!$model->onPay($payType)) {
            return $this->renderError($model->getError() ?: '订单支付失败');
        }
        // 构建微信支付请求
        $payment = $model->onOrderPayment($this->user, $model, $payType);
        // 支付状态提醒
        return $this->renderSuccess([
            'order_id' => $model['order_id'],   // 订单id
            'pay_type' => $payType,             // 支付方式
            'payment' => $payment               // 微信支付参数
        ], ['success' => '支付成功', 'error' => '订单未支付']);
    }

    /**
     * 获取订单核销二维码
     * @param $order_id
     * @return array
     * @throws \app\common\exception\BaseException
     * @throws \think\exception\DbException
     */
    public function extractQrcode($order_id)
    {
        // 订单详情
        $order = OrderModel::getUserOrderDetail($order_id, $this->user['user_id']);
        // 判断是否为待核销订单
        if (!$order->checkExtractOrder($order)) {
            return $this->renderError($order->getError());
        }
        $Qrcode = new ExtractQRcode(
            $this->wxapp_id,
            $this->user,
            $order_id,
            OrderTypeEnum::MASTER
        );
        return $this->renderSuccess([
            'qrcode' => $Qrcode->getImage(),
        ]);
    }

}
