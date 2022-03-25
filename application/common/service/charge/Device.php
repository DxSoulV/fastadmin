<?php

namespace app\common\service\charge;

use app\common\library\SocketClient;
use app\common\model\Users as UserModel;

/**
 * 已完成订单结算服务类
 * Class Complete
 * @package app\common\service\charge
 */
class Device
{
    /* @var array $addressArray socket address */
    private $addressArray = ["tcp://127.0.0.1:8298"];

    /* @var SocketClient $socketClient */
    private $socketClient;

    /**
     * 构造方法
     * Device constructor.
     */
    public function __construct()
    {
        $this->socketClient = SocketClient::instance("ChargeDeviceControl");
        $this->socketClient->config($this->addressArray);
    }

    /**
     * 执行充电订单指令下发操作
     * @param \think\Collection|array $order
     * @return bool
     * @throws \app\common\exception\BaseException
     * @throws \think\Exception
     * @throws \think\exception\DbException
     * @throws \Exception
     */
    public function charge($order)
    {
        $params['command'] = "charge.start";
        $params['serial_no'] = $order['serial_no'];
        $params['message_id'] = 96;
        $params['order_no'] = $order['serial_no'].$order['serial_no'];
        $params['port_num'] = $order['port_num'];
        $params['charge_times'] = $order['charge_times'];
        $return = $this->socketClient->boxcall($params);
        if($return['code']==1) {
            $this->success($return['msg']);
        } else {
            $this->error($return['msg']);
        }
        return true;
    }
}