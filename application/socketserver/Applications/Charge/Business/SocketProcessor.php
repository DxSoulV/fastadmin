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

/**
 * Airplus协议及逻辑处理
 *
 * example:
 * Workerman\Lib\Timer::add($time_interval, callback, array($arg1, $arg2..));
 */
class SocketProcessor
{
	/**
	 * airzuche socket processor
	 * 
	 * @param string $client_id
	 * @param array $message
	 */
	public static function socketProcessor($gateway_port, $client_id, $message) {
		switch($gateway_port) {
			case AirConstants::THREAD_CLIENT_SOCKET_PORT:   //速锐得用户端socket消息接收端口
				echo "the thread client message is: " . json_encode($message) . "\n";
				ThreadClientSocketProcessor::clientSocketProcessor($client_id, $message);
				break;
			case AirConstants::THREAD_DEV_SOCKET_PORT:   //速锐得设备socket消息接收端口
				echo "the thread dev message is: " . $message . "\n";
				ThreadSocketProcessor::threadSocketProcessor($client_id, explode(AirConstants::DELIMITER_COMMA, $message));
				break;
			case AirConstants::COBIKE_APP_SOCKET_PORT:
				echo "the cobike app message is: " . json_encode($message) . "\n";
				CoBikeSocketProcessor::cobikeSocketProcessor($client_id, $message);
				break;
			case AirConstants::COBIKE_LHBOX_SOCKET_PORT:
				echo "the linghang box message is: " . json_encode($message) . "\n";
				LHBoxSocketProcessor::lhboxSocketProcessor($client_id, $message);
				break;
            case AirConstants::LH_CAR_APP_SOCKET_PORT:
                echo "the linghang car app message is: " . json_encode($message) . "\n";
                LHCarAppSocketProcessor::appSocketProcessor($client_id, $message);
                break;
            case AirConstants::LH_CAR_BOX_SOCKET_PORT:
                echo "the linghang car box message is: " . json_encode($message) . "\n";
                LHCarBoxSocketProcessor::boxSocketProcessor($client_id, $message);
                break;
		}
	}
}