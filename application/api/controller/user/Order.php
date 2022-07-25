<?php

namespace app\api\controller\user;

use app\api\model\CommunityChargeOrder as OrderModel;
use app\api\model\Setting as SettingModel;
use app\common\controller\Api;
use app\common\enum\community\charge\OrderStatus;
use app\common\library\helper;
use app\common\service\charge\Device as DeviceService;
use app\common\service\charge\CarDevice as CarDeviceService;
use app\common\service\Message as MessageService;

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
     * 取消订单
     * @param $order_no
     * @return array
     * @throws \Exception
     * @throws \app\common\exception\BaseException
     * @throws \think\exception\DbException
     */
    public function cancel($order_no)
    {
        $model = OrderModel::getUserOrderDetailByOrderNo($order_no, $this->user['id']);
        if ($model->cancel($this->user)) {
            return $this->renderSuccess(null,$model->getError() ?: '订单取消成功');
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
        if(helper::isZHCCarChargeDevice($model['charge_device_type'])) {
            $deviceService = new CarDeviceService;
        } else if(helper::isZHCBikeChargeDevice($model['charge_device_type'])) {
            $deviceService = new DeviceService;
        } else {
            return $this->error("设备类型不支持");
        }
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
        if(helper::isZHCCarChargeDevice($model['charge_device_type'])) {
            $deviceService = new CarDeviceService;
        } else if(helper::isZHCBikeChargeDevice($model['charge_device_type'])) {
            $deviceService = new DeviceService;
        } else {
            return $this->error("设备类型不支持");
        }
        if($deviceService->stop($model)) {
            $charge_time = ceil((time() - $model['start_time']) / 60);
            if ($model->settle($this->user, $charge_time)) {
                $messageService = new MessageService($model['company_id']);
                $messageService->chargeComplete($model, $this->user);
                return $this->renderSuccess();
            }
            return $this->error($model->getError());
        } else {
            return $this->error($deviceService->getMessage());
        }
    }

}
