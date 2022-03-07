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
class CoBikeSocketProcessor
{
	/**
	 * cobike socket processor
	 * 
	 * @param string $client_id
	 * @param array $message
	 */
	public static function cobikeSocketProcessor($client_id, $message)
	{
		/**
		 * 1、数据进行本地存储后，如果是里程及地理位置信息查询，则直接通过redis获取，如果redis没有则从db获取
		 * 2、只有反控命令才需要airzuche <-> airplus 之间进行socket通讯交互
		 */
		//将airzuche客户端连接加入客户端转发群组
		Gateway::joinGroup($client_id, $message['serialNo'] . CobikeConstants::COBIKE);
		 
		//如果airzuche客户端连接的devId对应的车载终端在线，那么直接转发消息；如果不在线，给客户端返回终端离线消息
		$uid = $message['serialNo'] . CobikeConstants::AIRBIKE;
		if(Gateway::isUidOnline($uid)) {
			Gateway::sendToUid($uid, LHBoxSocketProcessor::boxReqParser($message));
		} else {
			Gateway::sendToCurrentClient(array('code'=>400,'msg'=>'车载设备离线'));
		}
	}
	
	
}