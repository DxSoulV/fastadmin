<?php

namespace app\api\behavior\community\charge\order;

use app\common\enum\community\charge\OrderStatus;
use app\common\service\Message as MessageService;
use app\common\service\charge\Device as DeviceService;
use app\common\service\charge\CarDevice as CarDeviceService;
use app\common\enum\OrderType as OrderTypeEnum;
use think\Model;

/**
 * 订单支付成功后扩展类
 * Class PaySuccess
 * @package app\api\behavior\community\charge\order
 */
class PaySuccess
{
    // 订单信息
    private $order;

    // 用户信息
    private $user;

    // 订单类型
    private $orderType;

    private $companyId;

    /**
     * 订单来源回调业务映射类
     * @var array
     */
//    protected $sourceCallbackClass = [
//        OrderSourceEnum::MASTER => 'app\api\service\master\order\PaySuccess',
//        OrderSourceEnum::BARGAIN => 'app\api\service\bargain\order\PaySuccess',
//        OrderSourceEnum::SHARP => 'app\api\service\sharp\order\PaySuccess',
//    ];

    /**
     * 执行入口
     * @param $order
     * @param int $orderType
     * @return bool
     * @throws \app\common\exception\BaseException
     * @throws \think\Exception
     * @throws \think\exception\DbException
     */
    public function run($order, $user, $orderType = OrderTypeEnum::CHARGE)
    {
        // 设置当前类的属性
        $this->setAttribute($order, $user, $orderType);
        // 订单公共业务
        $this->onCommonEvent();
        // 充电订单业务
        if ($orderType == OrderTypeEnum::CHARGE) {
            $this->onChargeEvent();
        } else if($orderType == OrderTypeEnum::CAR_CHARGE) {
            $this->onCarChargeEvent();
        }
        return true;
    }

    /**
     * 设置当前类的属性
     * @param $order
     * @param $user
     * @param int $orderType
     */
    private function setAttribute($order, $user, $orderType = OrderTypeEnum::MASTER)
    {
        $this->order = $order;
        $this->user = $user;
        $this->companyId = $this->order['company_id'];
        $this->orderType = $orderType;
    }

    /**
     * 订单公共业务
     * @throws \app\common\exception\BaseException
     * @throws \think\Exception
     * @throws \think\exception\DbException
     */
    private function onCommonEvent()
    {
        // 发送消息通知 - todo: change to 订阅消息
//        (new MessageService)->payment($this->order, $this->orderType);
    }

    /**
     * 单车充电订单业务
     * @throws \app\common\exception\BaseException
     * @throws \think\exception\DbException
     * @throws \think\Exception
     */
    private function onChargeEvent()
    {
        // 给设备发送充电指令
        $deviceService = new DeviceService;
        $this->chargeProcess($deviceService);
    }

    /**
     * 汽车充电订单业务
     * @throws \app\common\exception\BaseException
     * @throws \think\exception\DbException
     * @throws \think\Exception
     */
    private function onCarChargeEvent()
    {
        // 给设备发送充电指令
        $deviceService = new CarDeviceService;
        $this->chargeProcess($deviceService);
    }

    /**
     * @param $deviceService
     * @return void
     * @throws \think\exception\DbException
     */
    private function chargeProcess($deviceService)
    {
        $messageService = new MessageService($this->order['company_id']);
        if($deviceService->charge($this->order)) {
            // 更新订单状态
            $save['step'] = OrderStatus::ORDER_CHARGING;
            $save['start_time'] = time();
            $this->order->save($save);
            // 发送充电启动通知
            $messageService->chargeStart($this->order, $this->user, $this->orderType);
        } else {
            // 发送充电异常通知
            $this->order->exception = $deviceService->getMessage();
            $messageService->chargeException($this->order, $this->user, $this->orderType);
        }
    }

}