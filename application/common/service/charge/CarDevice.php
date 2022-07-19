<?php

namespace app\common\service\charge;

use app\common\enum\charge\ChargeStatus;
use app\common\library\helper;
use app\common\library\SocketClient;
use Exception;

/**
 * 设备指令下方服务类
 * Class Complete
 * @package app\common\service\charge
 */
class CarDevice
{
    /* @var array $addressArray socket address */
    private $addressArray = ["tcp://127.0.0.1:9896"];

    /* @var SocketClient $socketClient */
    private $socketClient;

    private $message;

    /**
     * 构造方法
     * Device constructor.
     */
    public function __construct()
    {
        $this->socketClient = SocketClient::instance("ChargeCarDeviceControl");
        $this->socketClient->config($this->addressArray);
    }

    public function chargeSet($array, $sendOnly = false): bool
    {
        $params['msgType'] = 84;
        $params['devId'] = $array['serial_no'];
        $params['msgId'] = mt_rand(1, 65535);
        $params['eleLoss'] = 10;
        $chargePriceList = json_decode($array['price']['price_list'], true);
        $params['server'] = helper::bcmul(max(array_column($chargePriceList, 'service_price')),100);                      // 服务费
        $rates = [];
        foreach($chargePriceList as $item) {
            $rates[] = [
                'startTime' => $this->deviceTimeTransfer($item['start']),
                'endTime' => $this->deviceTimeTransfer($item['end']),
                'ele' => helper::bcmul($item['power_price'], 100)
            ];
        }
        $params['totalRate'] = count($chargePriceList);
        $params['rates'] = $rates;
        try {
            if($sendOnly) {
                $params['send_only'] = true;
                $this->socketClient->boxcall($params);
            } else {
                $return = $this->socketClient->boxcall($params);
                if($return['code'] == 1) {
                    $this->message = "设置费率成功";
                } else {
                    $this->message = "设置费率，错误消息：" . $return['msg'];
                    return false;
                }
            }
        } catch (Exception $e) {
            $this->message = "设置费率，异常信息：" . $e->getMessage();
            return false;
        }
        return true;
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
        $params['port_num'] = $order['charge_port'];        // 设备端口是从1开始计算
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
     * @param \think\Collection|array $data
     * @return bool
     * @throws \app\common\exception\BaseException
     * @throws \think\Exception
     * @throws \think\exception\DbException
     * @throws \Exception
     */
    public function changeip($data): bool
    {
        $params['command'] = "change.ip";
        $params['serial_no'] = $data['serial_no'];
        $params['message_id'] = 96;
        $params['ip'] = $data['ip'];
        try {
            $return = $this->socketClient->boxcall($params);
            if($return['code']==1) {
                if($return['data']['result'] == "00") {
                    $this->message = "修改IP成功";
                } else {
                    $this->message = "修改IP异常，错误码：" . $return['data']['result'];
                    return false;
                }
            } else {
                $this->message = "修改IP异常，错误消息：" . $return['msg'];
                return false;
            }
        } catch (Exception $e) {
            $this->message = "修改IP异常，异常信息：" . $e->getMessage();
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

    private function deviceTimeTransfer($time)
    {
        if(strcmp($time, "23:59")==0) {
            return 240;
        } else {
            $timeArray = explode(":", $time);
            return (intval($timeArray[0]) + helper::bcdiv(intval($timeArray[1]), 60)) * 10;
        }
    }
}