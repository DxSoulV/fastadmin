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

Class ThreadConstants
{
    public static $ctrlerr = array('501'=>'车辆安装设备号校验错误','502'=>'秘钥无效','503'=>'控制指令错误','504'=>'控制指令发送超时');
    
    const PRODUCTOR = 'threadtech';
    
	const YMDHIS = "Y-m-d H:i:s";
	
	const YMDHIS_DIGITAL = "Ymd His";
	
	const AMAP_LONGITUDE_REVISE = 0.00475;

	const AMAP_LATITUDE_REVISE = -0.00283;
	
	const AIRPLUS_THREAD_STATUS_STORING_LIMIT = 30;
	
	const AIRPLUS_THREAD_GPS_STORING_LIMIT = 2;
	
	const GPS_GATHERING_INTERVAL = 5;
	
	/**
	 * mysql table defination
	 */
	const AIRPLUS_TABLE_GPS = 'airplus.think_gps';
	
	const AIRPLUS_TABLE_OBD_STREAM = 'airplus.think_obdstream';
	
	const AIRPLUS_TABLE_DRIVE_HISTORY = 'airplus.think_drvhis';
	
	const AIRPLUS_TABLE_DTC = 'airplus.think_dtc';
	
	const AIRPLUS_TABLE_DEVICE_PARA = 'airplus.think_devpara';
	
	const AIRPLUS_TABLE_THREAD_GPS = 'airplus.think_thread_gps';
	
	const AIRPLUS_TABLE_THREAD_STATUS = 'airplus.think_thread_stat';
	
	const AIRPLUS_TABLE_THREAD_BMS_OBD_STREAM = 'airplus.think_bmstream';
	
	/**
	 * const for box protocal
	 */
	const PACKAGE_MIN_LENGTH = 14;
	
	const PROTOCAL_HEADER_T6 = '$T6';
	
	const PROTOCAL_ENDER = "\r\n";
	
	const ACK_MESSAGE_DATA_LENGTH = "0002";
	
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
	
	const START_STOP_FAILED_SIGNAL = "00";				//启动/熄火 失败信令
	
	const START_STOP_SUCCESS_SIGNAL = "01";				//启动/熄火  成功信令
	
	const HAND_BREAK_OUTSTANDING_SIGNAL = "11";			//0x3A 0x11 - signal
	
	const ALREADY_START_SIGNAL = "12";					//0x3A 0x12 - signal
	
	const OBD_OUTSTANDING_SIGNAL = "15";				//0x3A 0x15 - signal
	
	const SPEED_TOO_FAST_SIGNAL = "14";					//0x3B 0x14 - signal
	
	const AUTO_STOP_SIGNAL = "20";						//0x3B 0x20 - signal
	
	/**
	 * oil calculation used const
	 */
	const OIL_NOT_SUPPORT_HEX_STRING = "FFFFFFFF";
	
	const OIL_TYPE_NOT_SUPPORT = "N";
	
	const OIL_TYPE_PERCENT = "P";
	
	const OIL_TYPE_LITRE = "L";
	
	const OIL_NOT_SUPPORT = -1;
	
	/**
	 * the command according to the box's 0x60 response
	*/
	const UNLOCK_CAR = "unlockcar";		//0x33 0x01 - control command
	
	const LOCK_CAR = "lockcar";			//0x33 0x02 - control command
	
	const FIND_CAR = "findcar";			//0x33 0x0A - control command
	
	const START_CAR = "startcar";		//0x3A - start the car
	
	const STOP_CAR = "stopcar";			//0x3B - stop the car
	
	const LOCATION_INFORMATION = "locinfo";		//0x31 - point out the car info: gps, mileage, left oil
	
	const DTC = "dtc";					//0xa1 - diagnostic code
	
	const DRIVE_HISTORY = "drvhis";		//0xa7 - drive history
	
	const OBD_DATA_STREAM = "obdata";	//0xa6 - obd data stream
	
	const HEART_BEAT = "heartbeat";		//0x80 - heart beat
	
	const THREAD_GPS = "thread_gps";	//0x80 - thread gps
	
	const THREAD_STATUS = "thread_stat";	//0x80 - thread status
	
	const AIRPLUS_POKEYGO_CACHE_TIME_SYNC = "airplus_pokeygo_cache_timesync_";
	
	const AIRPLUS_POKEYGO_CACHE_GPS_POS = "airplus_pokeygo_cache_gpspos_";
	
	const AIRPLUS_POKEYGO_CACHE_CAR_STAT = "airplus_pokeygo_cache_carstat_";
	
	const AIRPLUS_POKEYGO_CACHE_NET_STAT = "airplus_pokeygo_cache_netstat_";
	
	const AIRPLUS_POKEYGO_CACHE_TRIP_TRACK = "airplus_pokeygo_cache_triptrack_";
	
	const AIRPLUS_POKEYGO_CACHE_DEV_MODE = "airplus_pokeygo_cache_devmode_";

    const AIRPLUS_POKEYGO_HASH_BOX_HEARBEAT = "airplus_pokeygo_hash_box_heartbeat";

	/**
	 * device active report message signal
	 */
	const TIME_SYNC_REQ_SIGNAL = "00";		                // 同步时间请求
	
	const REALTIME_GPS_POS_SIGNAL = "01";		            // 车辆实时定位
	
	const REALTIME_CAR_STAT_SIGNAL = "24";                  // 车辆实时状态
	
	const REALTIME_NETWORK_STAT_SIGNAL = "26";              // 车辆实时状态
	
	const CUREENT_DRIVE_CONCLUSION_SIGNAL = "53";           // 本次行程汇总统计
	
	const LISTEN_MODE_SIGNAL = "13";                        // 进入监听模式
	
	const SLEEP_MODE_SIGNAL = "14";                         // 进入休眠模式
	
	const SHUTDOWN_MODE_SIGNAL = "04";                      // 进入关机模式
	
	const HEARTBEAT_SIGNAL = "15";                          // 终端网络心跳
	
	const EXCEPTION_WARNING_SIGNAL = "22";				    // 车辆异常报警
	
	/**
	 * device system configuration command and signal
	 */
	const AT_CMD_PREFIX = 'AT+';

	const AT_CMD_BOX_INFO_REQ = 'SRI';                  // 终端信息查询，及对应的信令
	
	const SIGNAL_BOX_INFO_REQ = '81';
	
	const COMMAND_BOX_INFO_REQ = 'boxinfo';
	
	const AT_CMD_SET_TIME = 'SCRTC=';                   // 终端时间设定与查询，及对应的信令
	
	const SIGNAL_SET_TIME = '83';
	
	const COMMAND_SET_TIME = 'boxtime';
	
	const MSG_DESC_SET_TIME = '终端时间设定与查询';
	
	const AT_CMD_BOX_MAINTAIN = 'SCSYS';                // 终端维护，及对应的信令
	
	const SIGNAL_BOX_MAINTAIN = '8A';
	
	const COMMAND_BOX_MAINTAIN = 'boxmaintain';
	
	const MSG_BOX_MAINTAIN = '终端维护';
	
	const AT_CMD_AUTO_RESTART = 'SCRBT';                // 设置自动重启时间
	
	const AT_CMD_HEARTBEAT_RESP = 'SCHBT=';             // 心跳交互响应
	
	const AT_CMD_SERVER_ADDR = 'SCCTI';                 // 服务器地址设定与查询，及对应的信令
	
	const SIGNAL_SERVER_ADDR = '97';
	
	const COMMAND_SERVER_ADDR = 'serveraddr';
	
	
	
	const AT_CMD_APN_SET = 'SCAPN';                     // 设置APN接入点信息，及对应的信令
	
	const SIGNAL_APN_SET = '99';
	
	const COMMAND_APN_SET = 'apnset';
	
	

	const AT_CMD_SET_REALTIME_RPT_INTIVAL_BMS = 'SCCYCLE';              // 上传时间间隔设定与查询
	
	const SIGNAL_SET_REALTIME_RPT_INTIVAL = 'C4';                      
	
	const COMMAND_SET_REALTIME_RPT_INTIVAL = 'obdrptset';
	
	const COMMAND_SET_REALTIME_RPT_INTIVAL_BMS = 'bmsrptset';
	
	/**
	 * Control command
	 */
	const AT_CMD_KEY_RENEW = 'SCAKEY=';
	
	const SIGNAL_KEY_RENEW = '31';
	
	const COMMAND_KEY_RENEW = 'keyset';
	
	const AT_CMD_KEY_REQ = 'SRAKEY';
	
	const SIGNAL_KEY_REQ = '32';
	
	const COMMAND_KEY_REQ = 'keyinfo';
	
	/*
	 * control signal
	 */
	const SIGNAL_CONTROL_CAR = '33';
	
	/*
	 * 解锁
	 */
	const AT_CMD_UNLOCK_CAR = 'C01+';
	
	const SIGNAL_UNLOCK_CAR = 'C01';
	
	const COMMAND_UNLOCK_CAR = 'unlockcar';
	
	const MSG_UNLOCK_CAR = '解锁';
	
	/*
	 * 闭锁
	 */
	const AT_CMD_LOCK_CAR = 'C81+';
	
	const SIGNAL_LOCK_CAR = 'C81';
	
	const COMMAND_LOCK_CAR = 'lockcar';
	
	const MSG_LOCK_CAR = '锁车';
	
	/*
	 * 寻车
	 */
	const AT_CMD_FIND_CAR = 'C06+';
	
	const SIGNAL_FIND_CAR = 'C06';
	
	const COMMAND_FIND_CAR = 'findcar';
	
	const MSG_FIND_CAR = '寻车';
	
	/*
	 * 动力有效
	 */
	const AT_CMD_POWER_ON = 'C07+';
	
	const SIGNAL_POWER_ON = 'C07';
	
	const COMMAND_POWER_ON = 'poweron';
	
	const MSG_POWER_ON = '动力有效';
	
	/*
	 * 动力无效
	 */
	const AT_CMD_POWER_OFF = 'C87+';
	
	const SIGNAL_POWER_OFF = 'C87';
	
	const COMMAND_POWER_OFF = 'poweroff';
	
	const MSG_POWER_OFF = '动力无效';
	
	
	const CONTROL_RESP_CODE_PASS = '500';
	
	const CONTROL_RESP_CODE_DEV_ERR = '501';
	
	const CONTROL_RESP_CODE_KEY_ERR = '502';
	
	const CONTROL_RESP_CODE_AT_CMD_ERR = '503';
	
	const CONTROL_RESP_CODE_AT_TIMEOUT = '504';
	
	/**
	 * error code
	 */
	const SYSTEM_CONFIGURATION_CODE_101 = 101;
	
	const SYSTEM_CONFIGURATION_ERROR_101 = "RTC时间格式不正确";
	
	const SYSTEM_CONFIGURATION_CODE_102 = 102;
	
	const SYSTEM_CONFIGURATION_ERROR_102 = "RTC时间设置错误";
	
	const SYSTEM_CONFIGURATION_CODE_103 = 103;
	
	const SYSTEM_CONFIGURATION_ERROR_103 = "上传间隔时间设置不正确";
	
	const SYSTEM_CONFIGURATION_CODE_105 = 105;
	
	const SYSTEM_CONFIGURATION_ERROR_105 = "阀值类型错误";
	
	const SYSTEM_CONFIGURATION_CODE_106 = 106;
	
	const SYSTEM_CONFIGURATION_ERROR_106 = "Type指令错误";
	
	const SYSTEM_CONFIGURATION_CODE_107 = 107;
	
	const SYSTEM_CONFIGURATION_ERROR_107 = "当前设备为工作状态不能升级";
	
	const SYSTEM_CONFIGURATION_CODE_108 = 108;
	
	const SYSTEM_CONFIGURATION_ERROR_108 = "当前车辆 正在运行不允许获取";
	
	const SYSTEM_CONFIGURATION_CODE_109 = 109;
	
	const SYSTEM_CONFIGURATION_ERROR_109 = "终端与车辆未连接";
	
	const OBD_CODE_201 = 201;
	
	const OBD_ERROR_201 = "ECU未连接，无法获取故障码";
	
	const OBD_CODE_204 = 204;
	
	const OBD_ERROR_204 = "总里程校准数据不能为 0";
	
	const OBD_CODE_205 = 205;
	
	const OBD_ERROR_205 = "总里程校准失败";
	
	const OBD_CODE_206 = 206;
	
	const OBD_ERROR_206 = "清除故障码失败";
	
	const OBD_CODE_207 = 207;
	
	const OBD_ERROR_207 = "电压阀值设置超出范围";
	
	const OBD_CODE_208 = 208;
	
	const OBD_ERROR_208 = "超速阀值设置出范围";
	
	const GPRS_CODE_301 = 301;
	
	const GPRS_ERROR_301 = "连接信息参数设置不正确";
	
	const GPRS_CODE_302 = 302;
	
	const GPRS_ERROR_302 = "连接类型未设置";
	
	/**
	 * 标定车型
	 */
	const Standard_OBD = "0000";   //标准OBD
	
	const Standard_OBD_Desc = "标准OBD";
	
	const Volks_Audi = "0100";     //大众&奥迪
	
	const Volks_Audi_Desc = "大众&奥迪";
	
	const Toyota = "0200";         //丰田
	
	const Toyota_Desc = "丰田";
	    
	const Honda = "0300";          //本田
	
	const Honda_Desc = "本田";
	    
	const Nissan = "0400";         //日产
	
	const Nissan_Desc = "日产";
	
	const TL_XY_2010 = "0401";     //2010款天籁、2010款轩逸
	
	const TL_XY_2010_Desc = "2010款天籁、轩逸";
	    
	const XY_QJ_2013 = "0402";     //2013款轩逸、2010款奇骏
	
	const XY_QJ_2013_Desc = "2013款轩逸、2010款奇骏";
	    
	const Buick_GL8 = "0500";      //别克GL8 新款
	
	const Buick_GL8_Desc = "别克GL8新款";
	    
	const Ford = "0600";           //福特
	
	const Ford_Desc = "福特";
}

