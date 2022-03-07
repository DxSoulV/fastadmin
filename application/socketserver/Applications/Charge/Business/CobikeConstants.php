<?php
/**
 * This file is part of workerman.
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

Class CobikeConstants
{
    
    const COBIKE = "cobike";
    
    const AIRBIKE = "airbike";
    
    const DELIMITER_COMMA = ",";
	
	const PASS_CODE = 200;
	
	const PASS_MSG = "成功";
	
	const FAILED_CODE = 400;
	
	const FAILED_MSG = "失败";
	
	const IGNORE = "IGNORE";
	
	const UNSUPPORT = "UNSUPPORT";
	
	const YMDHIS = "Y-m-d H:i:s";
	
	const AMAP_LONGITUDE_REVISE = 0.00475;
	
	const AMAP_LATITUDE_REVISE = -0.00283;
	
	const LOW_POWER_ALARM_PERCENT = 30;
	
	const MIN_POWER = 32;	// 单车最低电压
	
	const POWER_LENGTH = 11;	// 最大电压 与 最低电压 差值
	
	/**
	 * hash constant
	 */
	const COBIKE_HASH_BINDLOCKER = "cobike_hash_bindlocker";
	
	const COBIKE_HASH_BIKEINFO = "cobike_hash_bikeinfo";
	
	const COBIKE_HASH_BINDINFO = "cobike_hash_bindinfo";
	
	//const COBIKE_HASH_BINDIND = "cobike_hash_bindind";		// 废除，使用cobike_hash_gpstobid代替
	
	const COBIKE_HASH_GPSTOBID = "cobike_hash_gpstobid";
	
	const COBIKE_HASH_HEARTBEAT = "cobike_hash_heartbeat";
	
	const COBIKE_HASH_LOWPOWER = "cobike_hash_lowpower_";
	
	const COBIKE_BOOKED_BIKE_PREFIX = "cobike_bookedbike_";
	
	/**
	 * mysql table defination
	 */
	const TABLE_PREFIX = "fa_";
	
	const TABLE_HEARTBEAT = "lhheartbeat";
	
	/**
	 * const for box protocal
	 */
	const PACKAGE_MIN_LENGTH = 14;
	
	const PROTOCAL_HEADER = "4C44";
	
	const PROTOCAL_ENDER = "AA";
	
	const ACK_MESSAGE_DATA_LENGTH = "0002";
	
	/**
	 * start or stop car error message
	*/
	const START_SUCCESS = "启动成功";						//0x3A 0x01
	
	const START_FAILED = "启动失败";						//0x3A 0x00
	
	const STOP_SUCCESS = "熄火成功";						//0x3B 0x01
	
	const STOP_FAILED = "熄火失败";						//0x3B 0x00
	
	const BOX_CONNECTION_FAILED = "反控链接失效，请联系管理员";	//box转发消息
	
	const BOX_DISPATCH_FAILED = "反控命令失败，请联系管理员";		//box转发消息
	
	const START_STOP_FAILED_SIGNAL = "00";				//启动/熄火 失败信令
	
	const START_STOP_SUCCESS_SIGNAL = "01";				//启动/熄火  成功信令
	
	/**
	 * the command according to the box's 0x60 response
	*/
	const START_CAR = "startcar";		// 0x33 0x01 - control command
	
	const START_CAR_MSG = "开电池锁";		// 通电 -> 开电池锁
	
	const STOP_CAR = "stopcar";		// 0x33 0x02 - control command
	
	const STOP_CAR_MSG = "解锁启动";		// 断电 -> 解锁启动
	
	const FIND_CAR = "findcar";			// 0x33 0x03 - control command
	
	const FIND_CAR_MSG = "寻车";
	
	const LOCK_CAR = "lockcar";			// 0x33 0x04 - control command
	
	const LOCK_CAR_MSG = "熄火防盗";			// 防盗 -> 熄火防盗
	
	const UNLOCK_CAR = "unlockcar";			// 0x33 0x02 - control command
	
	const UNLOCK_CAR_MSG = "解锁启动";			// 解除报警 -> 解锁启动
	
	const UNLOCK_POWER_MSG = "打开电池锁";
	
	const BOX_RESET = "boxreset";		// 0x33 0x05 - control command
	
	const BOX_RESET_MSG = "车载重启";
	
	const SET_PARA = "setpara";			// 0x34 - set box parameter command
	
	const RECOVERY = "recovery";		// 0x35 - recovery box to factory status
	
	const QUERY_PARA = "querypara";		// 0x3C - query para of the device
	
	const HEART_BEAT = "heartbeat";		// 0x80 - heart beat
	
	/**
	 * the box signal
	 */
	const BACKUP_SIGNAL = "00";
	
	const PLATFORM_ACK_SIGNAL = "30";				// platform ack msg
	
	const CONTROL_SIGNAL = "33";					// control command
	
	const START_CAR_SIGNAL = "01";					// start car
	
	const STOP_CAR_SIGNAL = "02";					// stop car
	
	const FIND_CAR_SIGNAL = "03";					// find car
	
	const LOCK_CAR_SIGNAL = "04";					// lock car
	
	const BOX_RESET_SIGNAL = "05";					// reset box
	
	const UNLOCK_CAR_SIGNAL = "06";					// unlock car - 解除报警
	
	const UNLOCK_POWER_SIGNAL = "07";				// unlock power - 电源开锁
	
	const SET_PARA_SIGNAL = "34";					// set box parameter
	
	const RECOVERY_SIGNAL = "35";					// recovery box to factory status
	
	const QUERY_PARA_SIGNAL = "3C";					// query parameter
	
	const BIKE_BIND_SIGNAL = "67";					// bike bind signal
	
	const HEART_BEAT_RESP_SIGNAL = "80";			// heart beat resp
	
	const CONTROL_RESP_SIGNAL = "60";				// control resp
	
	const QUERY_PARA_RESP_SIGNAL = "65";	        // query device parameter resp
}

