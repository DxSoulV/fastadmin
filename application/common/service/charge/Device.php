<?php

namespace app\common\service\charge;

use app\common\enum\charge\ChargeStatus;
use app\common\enum\charge\PortStatus;
use app\common\library\SocketClient;

/**
 * 已完成订单结算服务类
 * Class Complete
 * @package app\common\service\charge
 */
class Device
{
    /* @var array $addressArray socket address */
    private $addressArray = ["tcp://127.0.0.1:9898"];

    /* @var SocketClient $socketClient */
    private $socketClient;

    private $message;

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
     * 执行充电订单开始指令下发操作
     * @param \think\Collection|array $order
     * @return bool
     * @throws \app\common\exception\BaseException
     * @throws \think\Exception
     * @throws \think\exception\DbException
     * @throws \Exception
     */
    public function charge($order): bool
    {
        $params['command'] = "charge.start";
        $params['serial_no'] = $order['serial_no'];
        $params['message_id'] = 96;
        $params['order_no'] = $order['order_no'].$order['order_no'];
        $params['port_num'] = $order['charge_port'] - 1;        // 设备端口是从0开始计算
        $params['charge_times'] = $order['charge_times'];
        try {
            $return = $this->socketClient->boxcall($params);
            if($return['code'] == 1) {
                if(in_array($return['data']['result'], ["00", "02"])) {
                    $this->message = "设备已开启充电";
                } else if($return['data']['result'] == "01") {
                    $this->message = "请将充电插头插入充电桩端口 [" . $order['charge_port'] . "] 后重新点击开始充电";
                    return false;
                } else {
                    $this->message = "充电失败，错误原因：" . ChargeStatus::data()[$return['data']['result']]['describe'];
                    return false;
                }
            } else {
                $this->message = "充电异常，错误消息：" . $return['msg'];
                return false;
            }
        } catch (Exception $e) {
            $this->message = "充电异常，异常信息：" . $e->getMessage();
            return false;
        }
        return true;
    }

    /**
     * 执行充电订单结束指令下发操作
     * @param \think\Collection|array $order
     * @return bool
     * @throws \app\common\exception\BaseException
     * @throws \think\Exception
     * @throws \think\exception\DbException
     * @throws \Exception
     */
    public function stop($order): bool
    {
        $params['command'] = "charge.stop";
        $params['serial_no'] = $order['serial_no'];
        $params['message_id'] = 96;
        $params['port_num'] = $order['charge_port'] - 1;    // 设备端口是从0开始计算
        try {
            $return = $this->socketClient->boxcall($params);
            if($return['code']==1) {
                if(in_array($return['data']['result'], ["00", "02"])) {
                    $this->message = "结束充电成功";
                } else {
                    $this->message = "结束充电异常，错误码：" . $return['data']['result'];
                    return false;
                }
            } else {
                $this->message = "结束充电异常，错误消息：" . $return['msg'];
                return false;
            }
        } catch (Exception $e) {
            $this->message = "结束充电异常，异常信息：" . $e->getMessage();
            return false;
        }
        return true;
    }

    /**
     * 执行修改ip
     * @param \think\Collection|array $order
     * @return bool
     * @throws \app\common\exception\BaseException
     * @throws \think\Exception
     * @throws \think\exception\DbException
     * @throws \Exception
     */
    public function changeip($order): bool
    {
        $params['command'] = "change.ip";
        $params['serial_no'] = $order['serial_no'];
        $params['message_id'] = 96;
        $params['port_num'] = $order['charge_port'] - 1;    // 设备端口是从0开始计算
        try {
            $return = $this->socketClient->boxcall($params);
            if($return['code']==1) {
                if(in_array($return['data']['result'], ["00", "02"])) {
                    $this->message = "结束充电成功";
                } else {
                    $this->message = "结束充电异常，错误码：" . $return['data']['result'];
                    return false;
                }
            } else {
                $this->message = "结束充电异常，错误消息：" . $return['msg'];
                return false;
            }
        } catch (Exception $e) {
            $this->message = "结束充电异常，异常信息：" . $e->getMessage();
            return false;
        }
        return true;
    }

    /**
     * 返回错误消息
     * @return mixed
     */
    public function getMessage()
    {
        return $this->message;
    }
}