<?php
/**
 * This file is part of airplus.
 *
 * Licensed under The MIT License
 * For full copyright and license information, please see the MIT-LICENSE.txt
 * Redistributions of files must retain the above copyright notice.
 *
 * @author walkor<walkor@workerman.net>
 * @copyright walkor<walkor@workerman.net>
 * @link http://www.workerman.net/
 * @license http://www.opensource.org/licenses/mit-license.php MIT License
 */
namespace Charge\Business;

use GatewayWorker\Lib\Gateway;

/**
 * airzuche协议及逻辑处理
 *
 * example:
 * Workerman\Lib\Timer::add($time_interval, callback, array($arg1, $arg2..));
 */
class ThreadClientSocketProcessor
{
	/**
	 * airzuche socket processor
	 * 
	 * @param string $client_id
	 * @param array $message
	 */
	public static function clientSocketProcessor($client_id, $message) {
		/**
		 * 1、数据进行本地存储后，如果是里程及地理位置信息查询，则直接通过redis获取，如果redis没有则从db获取
		 * 2、只有反控命令才需要airzuche <-> airplus 之间进行socket通讯交互
		 */
		//将airzuche客户端连接加入客户端转发群组
		Gateway::joinGroup($client_id, $message['devId'] . AirConstants::CLIENTSIDE);
		//如果airzuche客户端连接的devId对应的车载终端在线，那么直接转发消息；如果不在线，给客户端返回终端离线消息
		$uid = $message['devId'] . AirConstants::DEVSIDE;
		if(Gateway::isUidOnline($uid)) {
// 			switch($message['productor']) {
// 				case ThreadConstants::PRODUCTOR:
// 					$dispatch = ThreadSocketProcessor::boxReqParser($message);
// 					break;
// 				default:
// 					$dispatch = AirPlusSocketProcessor::boxReqParser($message);
// 					break;
// 			}
			$dispatch = self::boxReqParser($message);
			Gateway::sendToUid($uid, $dispatch);
		} else {
			Gateway::sendToCurrentClient(['code'=>400, 'msg'=>'车载设备离线']);
		}
	}

    /**
     * client request transfer to box request
     * @param array $data
     * @return string
     */
    public static function boxReqParser($data) {
        $string = "";
        switch ($data['command']) {
            case ThreadConstants::COMMAND_BOX_INFO_REQ:
                $string = ThreadConstants::AT_CMD_PREFIX . ThreadConstants::AT_CMD_BOX_INFO_REQ;
                break;
            case ThreadConstants::COMMAND_SET_TIME:
                empty($data['value1']) ? $time=date(ThreadConstants::YMDHIS_DIGITAL, time()) : $time=$data['value1'];
                $string = ThreadConstants::AT_CMD_PREFIX . ThreadConstants::AT_CMD_SET_TIME . $time;
                break;
            case ThreadConstants::COMMAND_LOCK_CAR:
                $string = ThreadConstants::AT_CMD_PREFIX . ThreadConstants::AT_CMD_LOCK_CAR . $data['devId'];
                break;
            case ThreadConstants::COMMAND_UNLOCK_CAR:
                $string = ThreadConstants::AT_CMD_PREFIX . ThreadConstants::AT_CMD_UNLOCK_CAR . $data['devId'];
                break;
            case ThreadConstants::COMMAND_FIND_CAR:
                $string = ThreadConstants::AT_CMD_PREFIX . ThreadConstants::AT_CMD_FIND_CAR . $data['devId'];
                break;
        }
        return $string;
    }
}