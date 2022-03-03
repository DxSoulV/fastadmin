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

Class AirConstants
{
	const GPS_PI = 3.14159265358979324;

	const GPS_A = 6378245;
	
	const GPS_EE = 0.00669342162296594323;
    	
    const THREAD_CLIENT_SOCKET_PORT = 8283;
    
    const THREAD_DEV_SOCKET_PORT = 8284;
    
    const COBIKE_APP_SOCKET_PORT = 8286;
    
    const COBIKE_LHBOX_SOCKET_PORT = 8287;

    const LH_CAR_APP_SOCKET_PORT = 8288;

    const LH_CAR_BOX_SOCKET_PORT = 8289;
    
    const CLIENTSIDE = "clientside";
    
    const DEVSIDE = "devside";
    
    const DELIMITER_COMMA = ",";
    
	const EMPTY_STRING = "";
	
	const PASS_CODE = 200;
	
	const PASS = "PASS";
	
	const PASS_REASON = "成功";
	
	const FAILED_CODE = 400;
	
	const FAILED = "FAILED";
	
	const FAILED_REASON = "失败";
	
	const IGNORE = "IGNORE";
	
	const UNSUPPORT = "UNSUPPORT";
	
	const YMDHIS = "Y-m-d H:i:s";
	
	const OWNER = "OWNER";
	
	const RENTER = "RENTER";
	
	const MANAGEMENT = "MANAGEMENT";
	
	const AMAP_LONGITUDE_REVISE = 0.00475;

	const AMAP_LATITUDE_REVISE = -0.00283;

	const AIRPLUS_NONE_CACHE_STORING_LIMIT = 1;
	
	const AIRPLUS_CACHE_SMALL_STORING_LIMIT = 5;

	const AIRPLUS_CACHE_MIDDLE_STORING_LIMIT = 20;
	
	const AIRPLUS_CACHE_LARGE_STORING_LIMIT = 50;
	
	const AIRPLUS_CACHE_HUGE_STORING_LIMIT = 100;
	
	/**
	 * mysql table defination
	 */
	const TABLE_PREFIX = "fa_";
	
	const TABLE_TIMESYNC = "fa_timesync";
	
	const TABLE_GPS = "fa_gps";
	
	const TABLE_CARSTAT = "fa_carstat";
	
	const TABLE_NETSTAT = "fa_netstat";
	
	const TABLE_TRIPTRACK = "fa_triptrack";
	
	const TABLE_DEVMODE = "fa_devmode";
	
	/**
	 * start or stop car error message
	*/
	const START_SUCCESS = "启动成功";						//0x3A 0x01
	
	const START_FAILED = "启动失败";						//0x3A 0x00
	
	const HAND_BREAK_OUTSTANDING = "手刹未拉，车辆无法启动";	//0x3A 0x11
	
	const ALREADY_START = "车辆已启动，不需要再启动";			//0x3A 0x12
	
	const OBD_OUTSTANDING = "OBD未接入，无法远程启动";			//0x3A 0x15
	
	const STOP_SUCCESS = "熄火成功";						//0x3B 0x01
	
	const STOP_FAILED = "熄火失败";						//0x3B 0x00
	
	const SPEED_TOO_FAST = "车辆速度过快，无法熄火";			//0x3B 0x14
	
	//const AUTO_STOP = "30分钟没有使用车辆，车辆已自动熄火";		//0x3B 0x20
	const AUTO_STOP = "长时间未使用车辆，车辆已自动熄火";			//0x3B 0x20
	
	const BOX_CONNECTION_FAILED = "反控链接失效，请联系管理员";	//box转发消息
	
	const BOX_DISPATCH_FAILED = "反控命令失败，请联系管理员";		//box转发消息
	
	/**
	 * const for linghang box protocal
	 */
	const PACKAGE_MIN_LENGTH = 14;
	
	const PROTOCAL_HEADER = "4C44";
	
	const PROTOCAL_ENDER = "AA";
	
	const UNPACK_STR_START = "H4header/H2command/H14serialNo/H4datalength/H";
	
	const UNPACK_STR_END = "content/H2crc/H2ender";
	
	const ACK_MESSAGE_DATA_LENGTH = "0002";
}