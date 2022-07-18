<?php

namespace app\api\service\community\charge;

use app\api\model\CommunityChargeOrder as OrderModel;

use app\api\model\UserGrade;
use app\api\model\Users as UserModel;
use app\api\service\Common;
use app\api\service\Payment as PaymentService;
use app\common\enum\charge\PortStatus;
use app\common\library\helper;
use app\common\enum\community\charge\OrderStatus as OrderStatusEnum;
use app\common\exception\BaseException;
use app\common\service\charge\Device as DeviceService;
use app\common\service\Message as MessageService;

/**
 * 订单结算台服务类
 * Class Order
 * @package app\api\service\community\charge\order
 */
class Order
{
    /* $model OrderModel 订单模型 */
    public $model;

    // 当前企业id
    private $company_id;

    /* @var UserModel $user 当前用户信息 */
    private $user;

    /* @var UserGrade $grade 当前会员等级信息 */
    private $grade = null;

    // 订单结算设备
    private $device = null;

    // 错误代码
    protected $errorCode = 0;

    // 错误信息
    protected $error;

    /**
     * 订单结算api参数
     * @var array
     */
    private $param = [
        'serial_no' => '',      // 设备序列号
        'charge_port' => 0,     // 充电端口号
        'charge_times' => 0,    // 充电时长
        'community_id' => 0,    // 小区Id
    ];

    /**
     * 订单结算数据
     * @var array
     */
    private $orderData = [];

    /**
     * 构造函数
     * Order constructor.
     */
    public function __construct()
    {
        $this->model = new OrderModel;
        $this->company_id = OrderModel::$company_id;
    }

    /**
     * 设置结算台请求的参数
     * @param $param
     * @return array
     */
    public function setParam($param)
    {
        $this->param = array_merge($this->param, $param);
        return $this->getParam();
    }

    /**
     * 获取结算台请求的参数
     * @return array
     */
    public function getParam()
    {
        return $this->param;
    }

    /**
     * 订单确认-结算台
     * @param $user
     * @param $goodsList
     * @return array
     * @throws BaseException
     * @throws \think\Exception
     * @throws \think\db\exception\DataNotFoundException
     * @throws \think\db\exception\ModelNotFoundException
     * @throws \think\exception\DbException
     */
    public function onCheckout($user, $device)
    {
        $this->user = $user;
        if($user['user_grade_id']) $this->grade = UserGrade::get($user['user_grade_id']);
        $this->device = $device;
        // 订单确认-立即购买
        return $this->checkout();
    }

    /**
     * 订单结算台
     * @return array
     * @throws BaseException
     * @throws \think\Exception
     * @throws \think\db\exception\DataNotFoundException
     * @throws \think\db\exception\ModelNotFoundException
     * @throws \think\exception\DbException
     */
    private function checkout()
    {
        // 整理订单数据
        $this->orderData = $this->getOrderData();
        // 验证设备是否允许租用
        $this->validateDeviceStatus();
        // 验证用户是否重复订单
        $this->validateUserOrder($list);
        // 设置订单商品价格
        $this->setOrderPriceInfo();
        // 计算订单最终金额
        $this->setOrderPayPrice();
        // 返回订单数据
        return array_merge([
            'exist_order' => $list,
            'has_error' => $this->hasError(),
            'error_msg' => $this->getError(),
        ], $this->orderData);
    }

    /**
     * 整理订单数据(结算台初始化)
     * @return array
     */
    private function getOrderData()
    {
        return [
            // 设备信息
            'serial_no' => $this->param['serial_no'],
            // 充电端口
            'charge_port' => $this->param['charge_port'],
            // 充电时长
            'charge_times' => key_exists('charge_times', $this->param) ? $this->param['charge_times'] : 0,
            // 充电电量
            'charge_powers' => key_exists('charge_powers', $this->param) ? $this->param['charge_powers'] : 0,
            // 小区Id
            'community_charge_point_id' => $this->device['community_charge_point_id'],
            // 小区Id
            'community_id' => $this->device['community_id'],
            // 小区Id
            'company_id' => $this->device['company_id']
        ];
    }

    /**
     * 验证设备的状态
     * @return bool
     */
    private function validateDeviceStatus()
    {
        // 判断设备是否可租
        if(helper::isBikeChargeDevice($this->device['deviceType'])) {
            $portStat = substr($this->device['ports']['port_stat'], ($this->orderData['charge_port'] - 1) * 2, 2);
            if ($portStat != "00") {
                $this->error = "很抱歉，端口不可租，原因：" . PortStatus::data()[$portStat]['describe'];
                return false;
            }
            if($this->orderData['charge_times'] == 0) {
                $this->error = "电单车充电桩下单选择的充电时长为0";
                return false;
            }
        } else if(helper::isCarChargeDevice($this->device['deviceType'])) {
            $portStat = json_decode($this->device['ports']['port_stat'], true)[$this->orderData['charge_port'] - 1];
            if ($portStat != 0) {
                $this->error = "很抱歉，端口不可租，原因：" . CarPortStatus::data()[$portStat]['describe'];
                return false;
            }
            if($this->orderData['charge_powers'] == 0) {
                $this->error = "汽车充电桩下单选择的充电度数为0";
                return false;
            }
        }
        // 设备是否和用户商户一致
        if ($this->user['company_id'] != $this->device['company_id']) {
            $this->error = "很抱歉，设备 [{$this->orderData['serial_no']}] 信息与用户信息不匹配";
            return false;
        }
        return true;
    }

    /**
     * 验证用户是否重复订单
     * @return bool
     */
    private function validateUserOrder(&$list)
    {
        $list = $this->model->getList($this->user['id'], 'pending')->toArray()['data'];
        if(!empty($list)) {
            $this->errorCode = -9;
            $this->error = "您存在充电订单";
            return true;
        }
        return false;
    }

    /**
     * 设置订单的商品总金额(不含优惠折扣)
     */
    private function setOrderTotalPrice()
    {
        // 订单商品的总金额(不含优惠券折扣)
        $this->orderData['order_total_price'] = helper::number2(helper::getArrayColumnSum($this->goodsList, 'total_price'));
    }

    /**
     * 设置订单的价格信息
     */
    private function setOrderPriceInfo()
    {
        // 订单价格信息
        if(helper::isBikeChargeDevice($this->device['deviceType'])) {
            $this->orderData['community_charge_price_id'] = $this->device['price']['id'];
            $this->orderData['charge_time_unit'] = $this->device['price']['time_unit'] * $this->device['price']['time_num'];
            $this->orderData['charge_price_unit'] = helper::bcmul($this->device['price']['price_unit'], $this->device['price']['price_num']);
        } else if(helper::isCarChargeDevice($this->device['deviceType'])) {
            $this->orderData['community_car_charge_price_id'] = $this->device['price']['id'];
            $this->orderData['charge_price_list'] = $this->device['price']['price_list'];
        }
        $this->orderData['charge_device_type'] = $this->device['deviceType'];
        // 会员折扣信息
        if($this->grade != null) {
            $this->orderData['discount'] = $this->grade['discount'] / 10;
        } else {
            $this->orderData['discount'] = 1;
        }
    }

    /**
     * 设置订单的实际电力数
     */
    private function setOrderPayPrice()
    {
        // 订单电力
        if(helper::isBikeChargeDevice($this->orderData['charge_device_type'])) {
            $this->orderData['original_power_num'] = Common::powerNumCalc($this->orderData['charge_times'], $this->orderData['charge_time_unit'], $this->orderData['charge_price_unit']);
        } else {
            $this->orderData['original_power_num'] = Common::carPowerNumCalc($this->orderData['charge_powers'], json_decode($this->orderData['charge_price_list'], true));
        }
        $this->orderData['power_num'] = round($this->orderData['original_power_num'] * $this->orderData['discount'], 2);
        // 用户需要购买电力，如果0，则无需购买
        $this->orderData['buy_power_num'] = helper::bccomp($this->orderData['power_num'], $this->user['powers']) <= 0  ? 0 : helper::bcsub($this->orderData['power_num'], $this->user['powers']);
    }

    /**
     * 创建新订单
     * @param array $order 订单信息
     * @return bool
     * @throws \Exception
     */
    public function createOrder($order)
    {
        // 表单验证
        if (!$this->validateOrderForm($order)) {
            return false;
        }
        // 创建新的订单
        $status = $this->createOrderEvent($order);
        if($status) {
            return $this->model->onPaymentByBalance($this->model['order_no']);
        }
//        if ($status) {
//            // 给设备发送充电指令
//            $deviceService = new DeviceService;
//            if($deviceService->charge($this->model->toArray())) {
//                // 余额支付标记订单已支付
//                return $this->model->onPaymentByBalance($this->model['order_no']);
//            } else {
//                $this->error = $deviceService->getMessage();
//                return false;
//            }
//        }
        return $status;
    }

    /**
     * 创建订单事件
     * @param $order
     * @return bool
     * @throws BaseException
     * @throws \think\exception\DbException
     * @throws \Exception
     */
    private function createOrderEvent($order)
    {
        // 新增订单记录
        return $this->add($order);
    }

    /**
     * 构建支付请求的参数
     * @return array
     * @throws BaseException
     * @throws \think\exception\DbException
     */
    public function onOrderPayment()
    {
        return PaymentService::orderPayment($this->user, $this->model, $this->param['pay_type']);
    }

    /**
     * 表单验证 (订单提交)
     * @param array $order 订单信息
     * @param string $linkman 联系人
     * @param string $phone 联系电话
     * @return bool
     */
    private function validateOrderForm(&$order)
    {
        // 判断用户电力余额是否足够
        if ($order['buy_power_num'] > 0) {
            $this->error = '您的电力余额不足，请先充值电力';
            $this->errorCode = -1;
            return false;
        }
        return true;
    }

    /**
     * 当前订单是否存在和使用积分抵扣
     * @param $order
     * @return bool
     */
    private function isExistPointsDeduction($order)
    {
        return $order['is_allow_points'] && $order['is_use_points'];
    }

    /**
     * 新增订单记录
     * @param $order
     * @return false|int
     */
    private function add($order)
    {
        // 订单数据

        $data = [
            'users_id' => $this->user['id'],
            'order_no' => $this->model->orderNo(),
            'serial_no' => $order['serial_no'],
            'charge_port' => $order['charge_port'],
            'original_power_num' => $order['original_power_num'],
            'discount' => $order['discount'],
            'power_num' => $order['power_num'],
            'step' => OrderStatusEnum::ORDER_SUBMITTED,
            'community_charge_price_id' => $order['community_charge_price_id'],
            'community_charge_point_id' => $order['community_charge_point_id'],
            'community_id' => $order['community_id'],
            'company_id' => $order['company_id'],
        ];
        if(key_exists('charge_times', $order) && $order['charge_times']>0) {
            $data['charge_time_unit'] = $order['charge_time_unit'];
            $data['charge_price_unit'] = $order['charge_price_unit'];
            $data['charge_times'] = $order['charge_times'];
            $data['community_charge_price_id'] = $order['community_charge_price_id'];
        } else {
            $data['charge_price_list'] = $order['charge_price_list'];
            $data['charge_powers'] = $order['charge_powers'];
            $data['community_car_charge_price_id'] = $order['community_car_charge_price_id'];
        }
        // 保存订单记录
        return $this->model->save($data);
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
     * 获取错误信息
     * @return mixed
     */
    public function getError()
    {
        return $this->error ?: '';
    }

    /**
     * 获取错误代码
     * @return mixed
     */
    public function getErrorCode()
    {
        return $this->errorCode;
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