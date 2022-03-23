<?php

namespace app\api\controller\community\charge;

use app\api\model\Cart as CartModel;
use app\api\model\CommunityChargeOrder as OrderModel;
use app\api\model\CommunityChargePrice as PriceModel;
use app\api\model\CommunityChargeDevice as DeviceModel;
use app\api\service\community\charge\Order as OrderServiceModel;
use app\api\validate\community\charge\Order as OrderValidate;
use app\common\controller\Api;
use app\common\library\helper;

/**
 * 订单控制器
 * Class Order
 * @package app\api\controller
 */
class Order extends Api
{
    /* @var \app\api\model\Users $user */
    private $user;

    /* @var CheckoutValidate $validate */
    private $validate;

    /**
     * 构造方法
     * @throws \app\common\exception\BaseException
     * @throws \think\exception\DbException
     */
    public function _initialize()
    {
        parent::_initialize();
        // 用户信息
        $this->user = $this->getUser();
        // 验证类
        $this->validate = new OrderValidate;
    }

    /**
     * 订单确认-立即购买
     * @return array
     * @throws \app\common\exception\BaseException
     * @throws \think\exception\DbException
     * @throws \Exception
     */
    public function submit()
    {
        // 实例化结算台服务
        $OrderService = new OrderServiceModel;
        // 订单结算api参数
        $params = $OrderService->setParam($this->getParam([
            'serial_no' => '',
            'charge_port' => 0,
            'charge_times' => 0,
            'community_id' => 0,
        ]));
        // 表单验证
        if (!$this->validate->scene('communityCharge')->check($params)) {
            return $this->error($this->validate->getError());
        }
        // 获取价格信息
        $deviceModel = new DeviceModel;
        $deviceDetail = $deviceModel->getDetail($params['serial_no']);
        // 判断设备是否存在
        if ($deviceDetail == null) {
            return $this->error("很抱歉，设备 [{$params['serial_no']}] 不存在");
        }
        // 获取订单确认信息
        $orderInfo = $OrderService->onCheckout($this->user, $deviceDetail);
        if ($this->request->isGet()) {
            return $this->renderSuccess($orderInfo);
        }
        // 订单结算提交
        if ($OrderService->hasError()) {
            return $this->error($OrderService->getError());
        }
        // 下单时，需要检查用户不需要付费
        if(helper::bccomp($orderInfo['pay_price'], 0, 2) == 1) {
            $this->error("电力余额不足，请先充值", $orderInfo, -1);
        }
        // 创建订单
        if (!$OrderService->createOrder($orderInfo)) {
            return $this->error($OrderService->getError() ?: '订单创建失败', null, $OrderService->getErrorCode());
        }
//        // 返回结算信息
//        return $this->renderSuccess([
//            'order_id' => $OrderService->model['id'],   // 订单id
//            'pay_type' => $params['pay_type'],  // 支付方式
//        ], ['success' => '支付成功', 'error' => '订单未支付']);
        return $this->renderSuccess($orderInfo);
    }

    /**
     * 订单结算提交的参数
     * @param array $define
     * @return array
     */
    private function getParam($define = [])
    {
        return array_merge($define, $this->request->param());
    }

}
