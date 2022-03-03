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

Class LHCarConstants
{
    const QSTRING_EQUAL = "=";

    const QSTRING_SPLIT = "&";

    const LHCAR = "_lhcar";

    const AIRCAR = "_aircar";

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

    const LH_FOURCIRCLE_LOW_POWER_ALARM_THREAD = 55;

	const MIN_POWER = 32;	// 单车最低电压

	const POWER_LENGTH = 11;	// 最大电压 与 最低电压 差值

    const RTNSCOPE_GEOSTR_PRECISION = 8;

	/**
	 * hash constant
	 */
    const AIRPLUS_POKEYGO_CACHE_LH_CAR_GPS_POS = "airplus_pokeygo_cache_lh_car_gpspos";

    const AIRPLUS_POKEYGO_HASH_DEVICE_INFO = "airplus_pokeygo_hash_device_info";

    const AIRPLUS_POKEYGO_HASH_SERIAL_INDEXTO_DEVID = "airplus_pokeygo_hash_serial_indexto_devid";

    const AIRPLUS_POKEYGO_HASH_CAR_INFO = "airplus_pokeygo_hash_car_info";

    const AIRPLUS_POKEYGO_HASH_CAR_NO_INDEXTO_CAR_ID = "airplus_pokeygo_hash_car_no_indexto_car_id";

    const AIRPLUS_POKEYGO_HASH_DEVICE_ID_INDEXTO_CAR_ID = "airplus_pokeygo_hash_device_id_indexto_car_id";

    const AIRPLUS_POKEYGO_HASH_RENTED_CAR = "airplus_pokeygo_hash_rented_car";

    const AIRPLUS_POKEYGO_HASH_NETPOINT_INFO = "airplus_pokeygo_hash_netpoint_info";

    const AIRPLUS_POKEYGO_HASH_RTNPOINT_INFO = "airplus_pokeygo_hash_rtnpoint_info";

    const AIRPLUS_POKEYGO_HASH_RTNSCOPE_LIST = "airplus_pokeygo_hash_rtnscope_list";

    const AIRPLUS_POKEYGO_HASH_EFENCE_INFO = "airplus_pokeygo_hash_efence_info";

    const AIRPLUS_POKEYGO_HASH_AMAP_GFID_INDEX_TO_EFENCE_ID = "airplus_pokeygo_hash_amap_gfid_index_to_efence_id";

    const AIRPLUS_POKEYGO_HASH_MAINTAINER_INFO = "airplus_pokeygo_hash_maintainer_info";

    const AIRPLUS_POKEYGO_HASH_COMPANY_INFO = "airplus_pokeygo_hash_company_info";

    const AIRPLUS_POKEYGO_HASH_WECHAT_SUBSCRIBE_TMPL_INFO = "airplus_pokeygo_hash_wechat_subscribe_tmpl_info";

    const AIRPLUS_POKEYGO_HASH_AMAP_KEY_INFO = "airplus_pokeygo_hash_amap_key_info";

    const AIRPLUS_POKEYGO_HASH_AMAP_SERVICE_INFO = "airplus_pokeygo_hash_amap_service_info";

    const AIRPLUS_POKEYGO_HASH_LH_CAR_LOW_POWER_ALARMED_IND = "airplus_pokeygo_hash_lh_car_low_power_alarmed_ind";

    const AIRPLUS_POKEYGO_HASH_GO_WRANING_AREA_CANNOT_START_CAR = "airplus_pokeygo_hash_go_warning_area_cannot_start_car";

	/**
	 * mysql table defination
	 */
	const TABLE_PREFIX = "fa_";

	const TABLE_HEARTBEAT = "lhheartbeat";

    const TABLE_ALARM = "lhalarm";

    const TABLE_CARS = "cars";

    const TABLE_DEVICE = "device";

    const TABLE_NETPOINT = "netpoint";

    const TABLE_RTNPOINT = "rtnpoint";

    const TABLE_RTNSCOPE = "rtnscope";

    const TABLE_EFENCE = "efence";

    const TABLE_MAINTAINER = "maintainer";

    const TABLE_COMPANY = "company";

    const TABLE_SUBSCRIBETMPL = "subscribetmpl";

    const TABLE_AMAPKEY = "amapkey";

    const TABLE_AMAPSERVICE = "amapservice";

    /**
     * mysql table columns defination
     */
    const DEVICE_COLS = ["id", "company_id", "devtype_id", "serial_no", "mac", "blekey", "blepwd", "bind_ind", "status"];

    const CARS_COLS = ["id", "company_id", "car_no", "rtnpoint_id", "device_id", "rentcarprice_id", "rented_ind", "users_id", "status"];

    const NETPOINT_COLS = ["id", "company_id", "admin_id", "name", "shortname", "netaddr", "efence_ids", "status"];

    const RTNPOINT_COLS = ["id", "company_id", "multi_rtn_ind", "rtn_non_chk_ind", "netpoint_id", "province", "city", "district", "name", "address", "geostr", "lng", "lat", "maintainer_ids", "status"];

    const RTNSCOPE_COLS = ["id", "rtnpoint_id", "geostr", "east", "west", "north", "south"];

    const EFENCE_COLS = ["id", "company_id", "name", "fence_type", "go_warning_stop", "outers", "inners", "amapservice_id", "amap_gfid", "status"];

    const MAINTAINER_COLS = ["id", "company_id", "phone", "openid", "nickname", "head_image", "wxgender", "brand", "model", "city", "province", "realname", "id_type", "id_no", "id_image", "realstat", "createtime", "updatetime", "status"];

    const COMPANY_COLS = ["id","name","contract","logo_image","city_point_ind","clientId","clientSecret","mqttPwd","admin_id","paytype","wxappid","wxappsecret","wxappid_maintain","wxappsecret_maintain","mchid","mchkey","sslpath","sslcert_file","sslkey_file","maintainer_id","status"];

    const SUBSCRIBE_COLS = ["rtncar_notify_maintainer_tmpl", "mt_authorization_remind_tmpl", "box_alarm_remind_tmpl", "rtncar_remind_tmpl", "rent_car_success_tmpl", "box_alarm_remind_tmpl", "control_car_remind_tmpl", "traffic_violation_remind_tmpl", "order_status_notify_tmpl", "deposit_refund_remind_tmpl", "authorization_remind_tmpl"];

    const AMAP_KEY_COLS = ["id", "name", "apikey", "status"];

    const AMAP_SERVICE_COLS = ["id", "amapkey_id", "amap_sname", "amap_sid", "status"];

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
    const UNLOCK_CAR = "unlockcar";			// 0x33 0x01

    const UNLOCK_CAR_MSG = "开车门";

    const LOCK_CAR = "lockcar";			    // 0x33 0x02

    const LOCK_CAR_MSG = "锁车门";

    const STOP_POWER = "stoppower";         // 0x33 0x03

    const STOP_POWER_MSG = "断油电";

    const START_POWER = "startpower";       // 0x33 0x04

    const START_POWER_MSG = "恢复油电";

    const UNLOACK_TRUNK = "unlocktrunk";    // 0x33 0x05

    const UNLOACK_TRUNK_MSG = "打开后备箱";

    const RAISE_WINDOW = "raisewindow";     // 0x33 0x06

    const RAISE_WINDOW_MSG = "升窗";

    const RESET_BOX = "resetbox";           // 0x33 0x07

    const RESET_BOX_MSG = "终端复位";

    const OPEN_GPS = "opengps";             // 0x33 0x08

    const OPEN_GPS_MSG = "开GPS";

    const CLOSE_GPS = "closegps";           // 0x33 0x09

    const CLOSE_GPS_MSG = "关GPS";

	const FIND_CAR = "findcar";			    // 0x33 0x0A

	const FIND_CAR_MSG = "寻车";

    const OPEN_ALARM = "openalarm";         // 0x33 0x0B

    const OPEN_ALARM_MSG = "报警开启";

    const CLOSE_ALARM = "closealarm";       // 0x33 0x0C

    const CLOSE_ALARM_MSG = "报警关闭";

    const OPEN_DEFENCE = "opendefence";     // 0x33 0x0D

    const OPEN_DEFENCE_MSG = "布防";

    const CLOSE_DEFENCE = "closedefence";   // 0x33 0x0E

    const CLOSE_DEFENCE_MSG = "撤防";

    const RESET_SERIAL_PORT_ONE = "resetportone";   // 0x33 0x0F

    const RESET_SERIAL_PORT_ONE_MSG = "复位串口1";

    const RESET_SERIAL_PORT_TWO = "resetporttwo";   // 0x33 0x10

    const RESET_SERIAL_PORT_TWO_MSG = "复位串口2";

    const OPEN_POWER_LOCK = "openpowerlock";   // 0x33 0x11

    const STOP_AND_WARNING = "stopandwarning";   // 0x33 0x12

    const ONLY_WARNING = "onlywarning";   // 0x33 0x13

    const STOP_AND_OUTVALID = "stopandoutvalid";   // 0x33 0x14

    const START_AND_TIP = "startandtip";   // 0x33 0x15

    const STOP_AND_TIP = "stopandtip";   // 0x33 0x16

    const OPEN_POWER_LOCK_MSG = "打开电池柜";

	const SET_PARA = "setpara";			// 0x34 - set box parameter command

	const RECOVERY = "recovery";		// 0x35 - recovery box to factory status

    const RMV_ALARM = "rmvalarm";		// 0x36 - 取消报警

    const SHORTMSG = "shortmsg";		// 0x37 - 下发调度短信

    const SNAPSHOT = "snapshot";		// 0x43 - 下发实时拍照

    const TIMER_SNAPSHOT = "timersnap";	// 0x4A - 下发定时拍照指令

    const QUERY_BLE = "queryble";	    // 0x5C - 查询蓝牙状态

    const TRANSFER_DATA = "transferdata";// 0x5D - 透传数据

	const QUERY_PARA = "querypara";		// 0x3C - query para of the device

	const HEART_BEAT = "heartbeat";		// 0x80 - heart beat

	/**
	 * the box signal
	 */
	const BACKUP_SIGNAL = "00";

	const PLATFORM_ACK_SIGNAL = "30";				// platform ack msg

	const CONTROL_SIGNAL = "33";					// control command

    const UNLOCK_CAR_SIGNAL = "01";					// 开车门

    const LOCK_CAR_SIGNAL = "02";					// 关车门

	const STOP_POWER_SIGNAL = "03";					// 断油电

    const START_POWER_SIGNAL = "04";				// 恢复油电

    const UNLOACK_TRUNK_SIGNAL = "05";				// 打开后备箱

    const RAISE_WINDOW_SIGNAL = "06";				// 升窗

    const RESET_BOX_SIGNAL = "07";				    // 终端复位

    const OPEN_GPS_SIGNAL = "08";				    // 开GPS

    const CLOSE_GPS_SIGNAL = "09";				    // 关GPS

    const FIND_CAR_SIGNAL = "0A";					// 寻车

    const OPEN_ALARM_SIGNAL = "0B";					// 报警开启

    const CLOSE_ALARM_SIGNAL = "0C";				// 报警关闭

    const OPEN_DEFENCE_SIGNAL = "0D";				// 布防

    const CLOSE_DEFENCE_SIGNAL = "0E";				// 撤防

    const RESET_SERIAL_PORT_ONE_SIGNAL = "0F";		// 复位串口1

    const RESET_SERIAL_PORT_TWO_SIGNAL = "10";		// 复位串口2

    const OPEN_POWER_LOCK_SIGNAL = "11";            // 打开电池柜

    const STOP_AND_WARNING_SIGNAL = "12";           // 进入告警区域断电并告警

    const ONLY_WARNING_SIGNAL = "13";               // 进入告警区域告警

    const STOP_AND_OUTVALID_SIGNAL = "14";          // 离开有效区域断电并告警

    const START_AND_TIP_SIGNAL = "15";              // 下单启动车辆并欢迎提示

    const STOP_AND_TIP_SIGNAL = "16";               // 还车并提醒提示

	const SET_PARA_SIGNAL = "34";					// set box parameter

	const RECOVERY_SIGNAL = "35";					// recovery box to factory status

    const RMV_ALARM_SIGNAL = "36";		// 0x36 - 取消报警

    const SHORTMSG_SIGNAL = "37";		// 0x37 - 下发调度短信

    const SNAPSHOT_SIGNAL = "43";		// 0x43 - 下发实时拍照

    const TIMER_SNAPSHOT_SIGNAL = "4A";	// 0x4A - 下发定时拍照指令

    const QUERY_BLE_SIGNAL = "5C";	    // 0x5C - 查询蓝牙状态

    const TRANSFER_DATA_SIGNAL = "5D";// 0x5D - 透传数据

	const QUERY_PARA_SIGNAL = "3C";					// query parameter

	const BIKE_BIND_SIGNAL = "67";					// bike bind signal

	const HEART_BEAT_RESP_SIGNAL = "80";			// heart beat resp

	const CONTROL_RESP_SIGNAL = "60";				// control resp

	const QUERY_PARA_RESP_SIGNAL = "65";	        // query device parameter resp

    /**
    * alarm status & msg
    */
    const LOW_POWER_ALARM_MSG = "低电压: ";
    public static $ALATM_STATUS = [0x80, 0x40, 0x20, 0x10, 0x08, 0x04, 0x02];
    public static $ALATM_MSG_1 = ["紧急求助", "", "", "GPS天线开路", "GPS天线短路", "", "掉电"];
    public static $ALATM_MSG_2 = ["", "", "", "", "电池柜非法打开", "", ""];
    public static $ALATM_MSG_3 = ["碰撞", "", "", "GPS模块故障", "", "", ""];

    const ILLEGAL_MOVE_WARN_MSG = "救命啊偷东西啊救命啊偷东西啊救命啊偷东西啊";

    const LEFT_VALID_EFENCE_WARN_MSG = "您已越界请返回您已越界请返回您已越界请返回";

    const GOING_WARNING_EFENCE_WARN_MSG = "前方危险立即返回前方危险立即返回前方危险立即返回";

    const AMAP_TRACK_DOMAIN = "https://tsapi.amap.com/";

    const AMAP_TRACK_GEFENCE_POS_CHECK = "v1/track/geofence/status/location";
}

