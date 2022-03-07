<?php
/**
 * ThreadSocketProcessor.php
 * @copyright           airzuche
 * @license             http://www.airzuche.com
 * @lastmodify          2016-3-12
 * */
namespace Charge\Business;

use GatewayWorker\Lib\Gateway;
use GatewayWorker\Lib\DbRedis;

/**
 * ThreadSocketProcessor协议及逻辑处理
 * 
 * example:
 * Workerman\Lib\Timer::add($time_interval, callback, array($arg1, $arg2..));
 */
class ThreadSocketProcessor 
{
    /*
     * 设备消息处理
     */
    public static function threadSocketProcessor($client_id, $message)
    {
        $redis = DbRedis::instance('airplus_redis');
        // 消息绑定
        $devId = $message[1] . AirConstants::DEVSIDE;
        $client_id_arr = Gateway::getClientIdByUid($devId);
        if(empty($client_id_arr)) {
            Gateway::bindUid($client_id, $devId);
        } else if($client_id_arr[0]!=$client_id) {
            Gateway::unbindUid($client_id_arr[0], $devId);
            Gateway::bindUid($client_id, $devId);
        }
        // 消息处理
        $command = strtoupper($message[2]);
        switch($command) {
            /*
             * 终端主动上报消息
             */
            case ThreadConstants::TIME_SYNC_REQ_SIGNAL:                         // 同步时间请求
                // 将数据进行存储处理
                $array = self::timeSyncRespParser($message);
                Util::dataStoring($redis, ThreadConstants::AIRPLUS_POKEYGO_CACHE_TIME_SYNC . $message[1], $array, AirConstants::AIRPLUS_CACHE_SMALL_STORING_LIMIT, AirConstants::TABLE_TIMESYNC);
                //给box返回响应消息
                $resp = Util::thread_command_generator(ThreadConstants::AT_CMD_SET_TIME, $message[3]) . date(ThreadConstants::YMDHIS_DIGITAL, time());
                Gateway::sendToCurrentClient($resp);
                break;
            case ThreadConstants::REALTIME_GPS_POS_SIGNAL:                      // 实时GPS
            case ThreadConstants::EXCEPTION_WARNING_SIGNAL:                     // 异常报警
                // 将数据进行存储处理
                $array = self::realtimeGpsRespParser($message);
                Util::dataStoring($redis, ThreadConstants::AIRPLUS_POKEYGO_CACHE_GPS_POS. $message[1], $array, AirConstants::AIRPLUS_CACHE_MIDDLE_STORING_LIMIT, AirConstants::TABLE_GPS);
                break;
            case ThreadConstants::REALTIME_CAR_STAT_SIGNAL:                     // 实时车辆状态
                // 将数据进行存储处理
                $array = self::realtimeCarStatRespParser($message);
                Util::dataStoring($redis, ThreadConstants::AIRPLUS_POKEYGO_CACHE_CAR_STAT. $message[1], $array, AirConstants::AIRPLUS_NONE_CACHE_STORING_LIMIT, AirConstants::TABLE_CARSTAT);
                break;
            case ThreadConstants::REALTIME_NETWORK_STAT_SIGNAL:                 // 实时网络状态
                // 将数据进行存储处理
                $array = self::realtimeNetStatRespParser($message);
                Util::dataStoring($redis, ThreadConstants::AIRPLUS_POKEYGO_CACHE_NET_STAT. $message[1], $array, AirConstants::AIRPLUS_CACHE_MIDDLE_STORING_LIMIT, AirConstants::TABLE_NETSTAT);
                break;
            case ThreadConstants::CUREENT_DRIVE_CONCLUSION_SIGNAL:              // 本次行程统计信息
                // 将数据进行存储处理
                $array = self::driveConclusionRespParser($message);
                Util::dataStoring($redis, ThreadConstants::AIRPLUS_POKEYGO_CACHE_TRIP_TRACK. $message[1], $array, AirConstants::AIRPLUS_CACHE_MIDDLE_STORING_LIMIT, AirConstants::TABLE_TRIPTRACK);
                break;
            case ThreadConstants::LISTEN_MODE_SIGNAL:                           // 进入监听模式
            case ThreadConstants::SLEEP_MODE_SIGNAL:                            // 进入休眠模式
            case ThreadConstants::SHUTDOWN_MODE_SIGNAL:                         // 进入关机模式
                // 将数据进行存储处理
                $array = self::devModeRespParser($message);
                Util::dataStoring($redis, ThreadConstants::AIRPLUS_POKEYGO_CACHE_DEV_MODE. $message[1], $array, AirConstants::AIRPLUS_CACHE_MIDDLE_STORING_LIMIT, AirConstants::TABLE_DEVMODE);
                break;
            case ThreadConstants::HEARTBEAT_SIGNAL:                             // 心跳
                // 存储设备在线时间
                $redis -> hSet(ThreadConstants::AIRPLUS_POKEYGO_HASH_BOX_HEARBEAT, $message[1], time());
//                //给box返回响应消息
//                $resp = ThreadConstants::AT_CMD_HEARTBEAT_RESP . $message[6];
//                Gateway::sendToCurrentClient($resp);
                break;
            /*
             * 服务器下发指令，终端回应的消息
             */
            case ThreadConstants::SIGNAL_BOX_INFO_REQ:
                // 收到终端的消息，将结果返回给客户端
                var_dump($message);
//                 $array = self::boxinfoRespParser($message);
//                 Util::boxMessageDispatcher($message[1], $array);
                break;
            case ThreadConstants::SIGNAL_CONTROL_CAR:
                $array = self::controlRespParser($message);
                Util::boxMessageDispatcher($message[1], $array);
                break;
            default:
                // do nothing
                break;
        }
    }
    
    /**
     * remote control response parser
     *
     * @param array $message
     * @return array $array
     */
    protected static function controlRespParser($message) {
    	$array = array();
    	switch($message[6]) {
    		case ThreadConstants::SIGNAL_LOCK_CAR:
//     			$array['command'] = ThreadConstants::COMMAND_LOCK_CAR;
    			$array['msg'] = ThreadConstants::MSG_LOCK_CAR;
    			break;
    		case ThreadConstants::SIGNAL_UNLOCK_CAR:
//     			$array['command'] = ThreadConstants::COMMAND_UNLOCK_CAR;
    			$array['msg'] = ThreadConstants::MSG_UNLOCK_CAR;
    			break;
    		case ThreadConstants::SIGNAL_FIND_CAR:
//     			$array['command'] = ThreadConstants::COMMAND_FIND_CAR;
    			$array['msg'] = ThreadConstants::MSG_FIND_CAR;
    			break;
			case ThreadConstants::SIGNAL_POWER_OFF:
// 			    $array['command'] = ThreadConstants::COMMAND_POWER_OFF;
			    $array['msg'] = ThreadConstants::MSG_POWER_OFF;
			    break;
			case ThreadConstants::SIGNAL_POWER_ON:
// 			    $array['command'] = ThreadConstants::COMMAND_POWER_ON;
			    $array['msg'] = ThreadConstants::MSG_POWER_ON;
			    break;
    	}
    	// msg
        switch($message[7]) {
            case ThreadConstants::CONTROL_RESP_CODE_PASS:
                $array['code'] = AirConstants::PASS_CODE;
                $array['msg'] .= AirConstants::PASS_REASON;
                break;
            case ThreadConstants::CONTROL_RESP_CODE_DEV_ERR:
            case ThreadConstants::CONTROL_RESP_CODE_KEY_ERR:
            case ThreadConstants::CONTROL_RESP_CODE_AT_CMD_ERR:
            case ThreadConstants::CONTROL_RESP_CODE_AT_TIMEOUT:
                $array['code'] = AirConstants::FAILED_CODE;
                $array['msg'] .= AirConstants::FAILED_REASON . AirConstants::DELIMITER_COMMA . ThreadConstants::$ctrlerr[$message[5]];
                break;
        }
        // 返回结果
        return $array;
    }
    
    /**
     * thread default heart beat when car started, which contains 6 group gps data
     * 
     * @param string $devId
     * @param array $content
     */
    protected static function gpsRespParser($devId, $content) {
        //process the device id
        $array['dev_id'] = $devId;
        
        //process the drive history
        $array['time'] = strtotime($content[5]);
        
        $counter = 1;
        $gps_end_pos = 17;
        for($i=0; $i<=5; $i++) {
            if($content[$gps_end_pos-$i*2]!=0) {
                $array['lng'.$counter] = Util::threadLongitudeParser($content[$gps_end_pos-$i*2-1]);
                $array['lat'.$counter] = Util::threadLatitudeParser($content[$gps_end_pos-$i*2]);
                $counter++;
            }
        }
        
        if($counter==1) $array = array();       //所有的gps数据都是0，那么返回空的gps array
        
        return $array;
    }
	
    /**
     * the parser for box response message 0x60, the corresponding request message is 0x34/0x35/0x36/0x37/0x38/0x3A/0x3B/0x52/0x55
     * @param string $command
     * @param string $reason
     * @param string $result
     * @return array
     */
    protected static function simpleRespParser($command, $reason, $message) {
    	//process the command
    	$array['command'] = $command;
    	
    	//process the result
    	if(stripos($message[4], "ERROR")!==false) {
    	    $array['result'] = AirConstants::FAILED;
    		$array['reason'] = $reason . AirConstants::FAILED_REASON;
    		
    		switch(str_ireplace("ERROR:", AirConstants::EMPTY_STRING, $message[4])) {
    		    case ThreadConstants::SYSTEM_CONFIGURATION_CODE_101:
    		        $array['reason'] .= AirConstants::DELIMITER_COMMA . ThreadConstants::SYSTEM_CONFIGURATION_ERROR_101;
    		        break;
    		    case ThreadConstants::SYSTEM_CONFIGURATION_CODE_102:
    		        $array['reason'] .= AirConstants::DELIMITER_COMMA . ThreadConstants::SYSTEM_CONFIGURATION_ERROR_102;
    		        break;
    		    case ThreadConstants::SYSTEM_CONFIGURATION_CODE_103:
    		        $array['reason'] .= AirConstants::DELIMITER_COMMA . ThreadConstants::SYSTEM_CONFIGURATION_ERROR_103;
    		        break;
    		    case ThreadConstants::SYSTEM_CONFIGURATION_CODE_105:
    		        $array['reason'] .= AirConstants::DELIMITER_COMMA . ThreadConstants::SYSTEM_CONFIGURATION_ERROR_105;
    		        break;
    		    case ThreadConstants::SYSTEM_CONFIGURATION_CODE_106:
    		        $array['reason'] .= AirConstants::DELIMITER_COMMA . ThreadConstants::SYSTEM_CONFIGURATION_ERROR_106;
    		        break;
    		    case ThreadConstants::SYSTEM_CONFIGURATION_CODE_107:
    		        $array['reason'] .= AirConstants::DELIMITER_COMMA . ThreadConstants::SYSTEM_CONFIGURATION_ERROR_107;
    		        break;
    		    case ThreadConstants::SYSTEM_CONFIGURATION_CODE_108:
    		        $array['reason'] .= AirConstants::DELIMITER_COMMA . ThreadConstants::SYSTEM_CONFIGURATION_ERROR_108;
    		        break;
    		    case ThreadConstants::SYSTEM_CONFIGURATION_CODE_109:
    		        $array['reason'] .= AirConstants::DELIMITER_COMMA . ThreadConstants::SYSTEM_CONFIGURATION_ERROR_109;
    		        break;
    		    case ThreadConstants::OBD_CODE_201:
    		        $array['reason'] .= AirConstants::DELIMITER_COMMA . ThreadConstants::OBD_ERROR_201;
    		        break;
    		    case ThreadConstants::OBD_CODE_204:
    		        $array['reason'] .= AirConstants::DELIMITER_COMMA . ThreadConstants::OBD_ERROR_204;
    		        break;
    		    case ThreadConstants::OBD_CODE_205:
    		        $array['reason'] .= AirConstants::DELIMITER_COMMA . ThreadConstants::OBD_ERROR_205;
    		        break;
    		    case ThreadConstants::OBD_CODE_206:
    		        $array['reason'] .= AirConstants::DELIMITER_COMMA . ThreadConstants::OBD_ERROR_206;
    		        break;
    		    case ThreadConstants::OBD_CODE_207:
    		        $array['reason'] .= AirConstants::DELIMITER_COMMA . ThreadConstants::OBD_ERROR_207;
    		        break;
    		    case ThreadConstants::OBD_CODE_208:
    		        $array['reason'] .= AirConstants::DELIMITER_COMMA . ThreadConstants::OBD_ERROR_208;
    		        break;
    		    case ThreadConstants::GPRS_CODE_301:
    		        $array['reason'] .= AirConstants::DELIMITER_COMMA . ThreadConstants::GPRS_ERROR_301;
    		        break;
    		    case ThreadConstants::GPRS_CODE_302:
    		        $array['reason'] .= AirConstants::DELIMITER_COMMA . ThreadConstants::GPRS_ERROR_302;
    		        break;
    		}
    	} else {
    		$array['result'] = AirConstants::PASS;
    		
    		if(strtoupper($message[4])=="OK") {
    		    $array['reason'] = $reason . AirConstants::PASS_REASON;
    		} else {
    		    $array['reason'] = $message[4];
    		    
//     		    if($command==ThreadConstants::COMMAND_QUERY_CAR_TYPE) {
//     		        switch($message[4]) {
//     		            case ThreadConstants::Standard_OBD:
//     		                $array['reason'] = $message[4];
//     		                break;
//     		            case ThreadConstants::Volks_Audi:
//     		                break;
//     		            case ThreadConstants::Toyota:
//     		                break;
//     		            case ThreadConstants::Honda:
//     		                break;
//     		            case ThreadConstants::Nissan:
//     		                break;
//     		            case ThreadConstants::TL_XY_2010:
//     		                break;
//     		            case ThreadConstants::XY_QJ_2013:
//     		                break;
//     		            case ThreadConstants::Buick_GL8:
//     		                break;
//     		            case ThreadConstants::Ford:
//     		                break;
//     		        }
//     		    } else {
//     		        $array['reason'] = $message[4];
//     		    }
    		}
    	}
    	
    	return $array;
    }
    
    /**
     * box drive history response message parser
     * @param string $content
     * @param string $command
     * @param boolean $hearbeat
     * @return array
     */
    protected static function timeSyncRespParser($message)
    {
        // 通用字段部分
        $array['serial_no'] = $message[1];
        $array['createtime'] = $array['updatetime'] = time();
        // E6终端数据处理逻辑
        if(strcasecmp($message[0],'$E6')==0) {
            $array['business_id'] = $message[3];            // 业务id
            $array['starttype'] = $message[5];              // 时间同步的启动事件
        }
        // 返回结果
        return $array;
    }
    
    protected static function realtimeGpsRespParser($message)
    {
        // 通用字段部分
        $array['serial_no'] = $message[1];
        $array['createtime'] = $array['updatetime'] = time();
        // E6终端数据处理逻辑
        if(strcasecmp($message[0],'$E6')==0) {
            $array['business_id'] = $message[3];          // 业务id
            $array['devtime'] = $message[5];              // 设备时间戳
            $array['sequences'] = $message[6];            // 流水号
            $array['satellites'] = $message[7];           // 卫星数
            if($message[8]<0) {
                $array['wgslng'] = 0 - $message[8];       // WGS-84经度, 西经
                $array['lngtype'] = 2;
            } else {
                $array['wgslng'] = $message[8];           // WGS-84经度，东经
                $array['lngtype'] = 1;
            }
            if($message[9]<0) {
                $array['wgslat'] = 0 - $message[9];       // WGS-84经度，南纬
                $array['lattype'] = 2;
            } else {
                $array['wgslat'] = $message[9];           // WGS-84纬度，北纬
                $array['lattype'] = 1;
            }
            $lnglatarr = Util::wgs84_to_gcj02($array['wgslat'], $array['wgslng']);
            $array['lng'] = $lnglatarr['lng'];            // 经度
            $array['lat'] = $lnglatarr['lat'];            // 纬度
            $array['gpspeed'] = $message[10];              // gps速度
            $array['altitude'] = $message[11];            // 海拔
            $array['horizontal'] = $message[12];          // 水平精度
            $array['head_angle'] = $message[13];          // 航向角度
        }
        // 返回结果
        return $array;
    }
    
    protected static function exceptionAlarmRespParser($message)
    {
        // 通用字段部分
        $array['serial_no'] = $message[1];
        $array['createtime'] = $array['updatetime'] = time();
        // E6终端数据处理逻辑
        if(strcasecmp($message[0],'$E6')==0) {
            $array['devtime'] = $message[5];              // 设备时间戳
            $array['alarmcode'] = $message[6];            // 异常报警代码
            $array['keystat'] = $message[7];              // 钥匙状态
            $array['speed'] = $message[8];                // 车速
            $array['satellites'] = $message[9];           // 卫星数
            if($message[9]<0) {
                $array['wgslng'] = 0 - $message[9];       // WGS-84经度, 西经
                $array['lngtype'] = 2;
            } else {
                $array['wgslng'] = $message[9];           // WGS-84经度，东经
                $array['lngtype'] = 1;
            }
            if($message[10]<0) {
                $array['wgslat'] = 0 - $message[10];      // WGS-84经度，南纬
                $array['lattype'] = 2;
            } else {
                $array['wgslat'] = $message[10];          // WGS-84纬度，北纬
                $array['lattype'] = 1;
            }
            $lnglatarr = Util::wgs84_to_gcj02($array['wgslat'], $array['wgslng']);
            $array['lng'] = $lnglatarr['lng'];            // 经度
            $array['lat'] = $lnglatarr['lat'];            // 纬度
            $array['gpspeed'] = $message[11];             // gps速度
            $array['altitude'] = $message[12];            // 海拔
            $array['horizontal'] = $message[13];          // 水平精度
            $array['head_angle'] = $message[14];          // 航向角度
        }
        // 返回结果
        return $array;
    }
    
    protected static function realtimeCarStatRespParser($message)
    {
        // 通用字段部分
        $array['serial_no'] = $message[1];
        $array['createtime'] = $array['updatetime'] = time();
        // E6终端数据处理逻辑
        if(strcasecmp($message[0],'$E6')==0) {
            $array['business_id'] = $message[3];          // 业务Id
            $array['devtime'] = $message[5];              // 当前时间
            $array['workmode'] = $message[6];             // 工作模式
            $array['powerstat'] = $message[7];            // 动力状态
            $array['keystat'] = $message[8];              // 钥匙状态
            $array['keyinstat'] = $message[9];            // 钥匙插入状态
            $array['doorstat'] = $message[10];             // 车门状态
            $array['endboxstat'] = $message[11];          // 后备箱状态
            $array['lockstat'] = $message[12];            // 门锁状态
            $array['windowstat'] = $message[13];          // 车窗状态
            $array['skystat'] = $message[14];             // 天窗状态
            $array['lightstat'] = $message[15];           // 车灯状态
            $array['gearstat'] = $message[16];            // 档位
            $array['parkstat'] = $message[17];            // 驻车状态
            $array['voltage'] = $message[18];             // 电瓶电压状态
            $array['motorspeed'] = $message[19];          // 发动机/电机转速
            $array['carspeed'] = $message[20];            // 车速
            $array['totalmileage'] = $message[21];        // 总里程
            $array['bmsvoltage'] = $message[22];          // 总电压
            $array['bmscurrent'] = $message[23];          // 总电流
            $array['leftpower'] = $message[24];           // 剩余电量
            $array['leftoil'] = $message[25];             // 剩余油量
            $array['leftmile'] = $message[26];            // 续航里程
            $array['chargestat'] = $message[27];          // 充电状态
            $array['netsignal'] = $message[28];           // 网络信号值
            $array['powerissue'] = $message[29];          // 发动机故障灯状态
            $array['reserved'] = $message[30];           // 预留字段
        }
        // 返回结果
        return $array;
    }
    
    protected static function realtimeNetStatRespParser($message)
    {
        // 通用字段部分
        $array['serial_no'] = $message[1];
        $array['createtime'] = $array['updatetime'] = time();
        // E6终端数据处理逻辑
        if(strcasecmp($message[0],'$E6')==0) {
            $array['business_id'] = $message[3];          // 业务id
            $array['devtime'] = $message[5];              // 当前时间
            $array['network'] = $message[6];              // 网络制式
            $array['netsignal'] = $message[7];            // 网络信号值
            $array['tac'] = $message[8];                  // 位置区码
            $array['cell_id'] = $message[9];              // 小区识别码
//            $array['mcc_mnc'] = $message[10];              // 运营商标识
        }
        // 返回结果
        return $array;
    }
    
    protected static function driveConclusionRespParser($message)
    {
        // 通用字段部分
        $array['serial_no'] = $message[1];
        $array['createtime'] = $array['updatetime'] = time();
        // E6终端数据处理逻辑
        if(strcasecmp($message[0],'$E6')==0) {
            $array['business_id'] = $message[3];              // 业务id
            $array['startuptime'] = $message[5];              // 启动时间
            $array['shutdowntime'] = $message[6];             // 熄火时间
            $array['voltage'] = $message[7];                  // 电瓶电压
            $array['idletimes'] = $message[8];                // 本次怠速时长
            $array['drivetimes'] = $message[9];               // 本次行驶时长
            $array['drivemiles'] = $message[10];               // 本次行驶里程
            $array['consumed'] = $message[11];                // 本次耗电/油量
            $array['maxspeed'] = $message[12];                // 本次最高车速
            $array['breaks'] = $message[13];                  // 本次刹车次数
            $array['speedups'] = $message[14];                // 本次急加速次数
            $array['speedowns'] = $message[15];               // 本次急减速次数
            $array['totalmileage'] = $message[16];            // 总里程
            $array['leftpower'] = $message[17];               // 剩余电/油量
        }
        // 返回结果
        return $array;
    }
    
    protected static function devModeRespParser($message)
    {
        // 通用字段部分
        $array['serial_no'] = $message[1];
        $array['mode'] = $message[2];
        $array['createtime'] = $array['updatetime'] = time();
        // E6终端数据处理逻辑
        if(strcasecmp($message[0],'$E6')==0) {
            $array['business_id'] = $message[3];              // 当前时间
            $array['devtime'] = $message[5];              // 当前时间
        }
        // 返回结果
        return $array;
    }
    
}
