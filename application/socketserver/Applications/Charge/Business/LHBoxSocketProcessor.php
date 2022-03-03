<?php
/**
 * AirPlusSocketProcessor.php
 * @copyright           airzuche
 * @license             http://www.airzuche.com
 * @lastmodify          2016-3-12
 * */
namespace Charge\Business;

use GatewayWorker\Lib\Gateway;
use GatewayWorker\Lib\DbRedis;
use GatewayWorker\Lib\Db;
use think\Exception;

/**
 * AirPlusSocketProcessor协议及逻辑处理
 * 
 * example:
 * Workerman\Lib\Timer::add($time_interval, callback, array($arg1, $arg2..));
 */
class LHBoxSocketProcessor 
{
	/**
	 * linghang cobike box socket processor
	 * 
	 * @param string $client_id
	 * @param array $message
	 */
    public static function lhboxSocketProcessor($client_id, $message) {
        $command = strtoupper($message['command']);
        switch($command) {
        	case CobikeConstants::BIKE_BIND_SIGNAL:		// 单车编号绑定消息 0x67
        		//根据心跳包进行client_id 和  box devId 的绑定，用于消息转发
        		$devId = $message['serialNo'] . CobikeConstants::AIRBIKE;
        		$client_id_arr = Gateway::getClientIdByUid($devId);
        		if(empty($client_id_arr)) {
        			Gateway::bindUid($client_id, $devId);
        		} else if($client_id_arr[0]!=$client_id) {
        			Gateway::unbindUid($client_id_arr[0], $devId);
        			Gateway::bindUid($client_id, $devId);
        		}
        		// 根据绑定locker返回相应绑定状态结果
//         		$redis = DbRedis::instance('cobike_redis');
//         		$bindvalue = $redis -> hGet(CobikeConstants::COBIKE_HASH_GPSTOBID, $message['serialNo']);
//         		if($bindvalue==false) {
//         			$bindlocker = $redis -> hGet(CobikeConstants::COBIKE_HASH_BINDLOCKER, 'dev_id');
//         			if($bindlocker===false) $redis -> hSet(CobikeConstants::COBIKE_HASH_BINDLOCKER, 'dev_id', $message['serialNo']);
//         			Gateway::sendToCurrentClient(self::boxRespGenerator($message, false));   //给box返回响应消息
//         		} else {
        			Gateway::sendToCurrentClient(self::boxRespGenerator($message));
//         		}
        		break;
            case CobikeConstants::HEART_BEAT_RESP_SIGNAL:		// 车载心跳 0x80
                //根据心跳包进行client_id 和  box devId 的绑定，用于消息转发
                $devId = $message['serialNo'] . CobikeConstants::AIRBIKE;
                $client_id_arr = Gateway::getClientIdByUid($devId);
                if(empty($client_id_arr)) {
                    Gateway::bindUid($client_id, $devId);
                } else if($client_id_arr[0]!=$client_id) {
                    Gateway::unbindUid($client_id_arr[0], $devId);
                    Gateway::bindUid($client_id, $devId);
                }
            	$startime = time();
            	try {
                    Gateway::sendToCurrentClient(self::boxRespGenerator($message));   //给box返回响应消息
                    $result = self::cobikeDataProcess($message);     //将数据进行存储处理
                } catch(Exception $e) {
            	    var_dump($e);
                }
                // 检测开机状态下，用户是否未关机，如果未关机，进行关机操作
                if($result['gpstat']&64) {
                	$redis = DbRedis::instance('cobike_redis');
                	$autostop = $redis -> hGet("cobike_hash_autostop", $message['serialNo']);
                	$chgpower = $redis -> get("cobike_chgpower_" . $message['serialNo']);
                	if($autostop!=false && $chgpower==false) {
                		$data['command'] = CobikeConstants::LOCK_CAR;
                		$data['devId'] = $message['serialNo'];
                		if(Gateway::isUidOnline($devId)) {
                			// sleep time 用于避免回复的心跳包消息 和 关机消息 同时下发，导致盒子不响应关机消息
                			$endtime = time();
                			$sleeptime = 1 + $startime - $endtime;
                			if($sleeptime>0) sleep($sleeptime);
                			Gateway::sendToUid($devId, self::boxReqParser($data));
                		}
                	}
                }
                break;
                /*
                 * 应答消息需要通过app worker转发给app
                 * 1、通过dev id从存储的app dispatch msg中获取的app的conn id
                 * 2、然后根据app的conn id获取对应的app connection，并发送回应数据
                 */
            case CobikeConstants::CONTROL_RESP_SIGNAL:	// 控制指令应答 0x60
                $array = self::commonRespParser($message['serialNo'], $message['content']);
                Util::boxMessageDispatcher($message['serialNo'], $array, CobikeConstants::COBIKE);
                break;
            case CobikeConstants::QUERY_PARA_RESP_SIGNAL:  //box参数查询 0x65
                $array = self::airplusDataStoring($message);     //将数据进行存储处理
                Util::boxMessageDispatcher($message['serialNo'], $array, CobikeConstants::COBIKE);
                break;
        }
    }
    
    /**
     * app request transfer to box request
     * @param array $data
     * @return string
     */
    public static function boxReqParser($data)
    {
    	switch ($data['command']) {
    		case CobikeConstants::START_CAR:
    			$string = self::requestParser(CobikeConstants::CONTROL_SIGNAL, $data['serialNo'], CobikeConstants::START_CAR_SIGNAL.CobikeConstants::BACKUP_SIGNAL);
    			break;
    		case CobikeConstants::STOP_CAR:
    			$string = self::requestParser(CobikeConstants::CONTROL_SIGNAL, $data['serialNo'], CobikeConstants::STOP_CAR_SIGNAL.CobikeConstants::BACKUP_SIGNAL);
    			break;
    		case CobikeConstants::FIND_CAR:
    			$string = self::requestParser(CobikeConstants::CONTROL_SIGNAL, $data['serialNo'], CobikeConstants::FIND_CAR_SIGNAL.CobikeConstants::BACKUP_SIGNAL);
    			break;
    		case CobikeConstants::LOCK_CAR:
    			$string = self::requestParser(CobikeConstants::CONTROL_SIGNAL, $data['serialNo'], CobikeConstants::LOCK_CAR_SIGNAL.CobikeConstants::BACKUP_SIGNAL);
    			break;
    		case CobikeConstants::UNLOCK_CAR:
    			$string = self::requestParser(CobikeConstants::CONTROL_SIGNAL, $data['serialNo'], CobikeConstants::UNLOCK_CAR_SIGNAL.CobikeConstants::BACKUP_SIGNAL);
    			break;
    		case CobikeConstants::BOX_RESET:
    			$string = self::requestParser(CobikeConstants::CONTROL_SIGNAL, $data['serialNo'], CobikeConstants::BOX_RESET_SIGNAL.CobikeConstants::BACKUP_SIGNAL);
    			break;
    		case CobikeConstants::RECOVERY:
    			$string = self::requestParser(CobikeConstants::RECOVERY_SIGNAL, $data['serialNo'], CobikeConstants::RECOVERY_SIGNAL.CobikeConstants::BACKUP_SIGNAL);
    			break;
    		case CobikeConstants::QUERY_PARA:
    			$string = self::requestParser(CobikeConstants::QUERY_PARA_SIGNAL, $data['serialNo'], "");
    			break;
    		case CobikeConstants::SET_PARA:
    			$string = self::requestParser(CobikeConstants::SET_PARA_SIGNAL, $data['serialNo'], $data['content']);  //设置参数需要airzuche端（app，后台）将content作为参数传递
    			break;
    	}
    	var_dump("the converted app cmd is: " . $string);
    	return $string;
    }
    
    private static function cobikeDataProcess($message)
    {
    	$redis = DbRedis::instance('cobike_redis');
    	$db = DB::instance('airbike_mysql');
    	
    	switch(strtoupper($message['command'])) {
    		case CobikeConstants::HEART_BEAT_RESP_SIGNAL:
    			$array = self::heartbeatDataParser($message['serialNo'], $message['content']);
    			self::heartbeatDataStoring($redis, $db, $message['serialNo'], $array);
                // 低电压预警
    			//if(bccomp($array['lat'], CoBikeConstants::AMAP_LONGITUDE_REVISE, 5)!=0) self::heartbeatDataStoring($redis, $db, $message['serialNo'], $array);
    			break;
    	}
    	
    	return $array;
    }
    
    /**
     * bike bind data parser
     * 
     * @param string $devId
     * @param string $content
     * @return array
     */
    private static function bikebindDataParser($devId, $content)
    {
    	//process the device id
    	$array['dev_id'] = $devId;
    	//$array['pbid'] = Util::bchexdec(substr($content, 0, 6));
    	
    	return $array;
    }
    
    /**
     * heart beat data parser
     * 
     * @param unknown $devId
     * @param unknown $content
     * @return number
     */
    private static function heartbeatDataParser($devId, $content)
    {
    	$array = array();
    	// process lng and lat
    	$lat = Util::gpsDfmConvertor((double)substr($content, 12, 2), round((double)substr($content, 14, 6)/10000, 4));
    	$lng = Util::gpsDfmConvertor((double)substr($content, 20, 3), round((double)substr($content, 23, 5)/1000, 3));
    	$array = Util::wgs84_to_gcj02($lat, $lng);
    	$array['gpstat'] = hexdec(substr($content, 36, 2));
    	//process the device id
    	$array['dev_id'] = $devId;
        $array['time'] = intval(substr($content, 0, 12))==0 ? Util::timeConvertor(substr($content, 0, 12), true) : 0;
    	// process the data fields
    	//$array['speed'] = Util::bchexdec(substr($content, 28, 4));
    	//$array['altitude'] = Util::bchexdec(substr($content, 32, 4));
    	//$array['mileage'] = Util::bchexdec(substr($content, 38, 6));
    	$array['mileage'] = intval(ltrim(substr($content, 38, 6), '0'));
    	$array['power'] = hexdec(substr($content, 44, 2));
    	$array['warn'] = hexdec(substr($content, 46, 2));
    	$array['systime'] = time();
    	//var_dump($array);
    	return $array;
    }
    
    /**
     * heartbeat gps data storing
     * 
     * @param connection $redis
     * @param connection $db
     * @param string $devId
     * @param array $message
     */
    private static function heartbeatDataStoring($redis, $db, $devId, $message)
    {
        Util::cobikeDataStoring($redis, $db, $devId, $message, CobikeConstants::TABLE_HEARTBEAT);
    }
    
    /**
     * box response message generator
     * @param array $data
     * @return string
     */
    private static function boxRespGenerator($data, $bindpassind=true)
    {
    	$reqCommand = strtoupper($data['command']);
    	switch($reqCommand) {
    		case CobikeConstants::HEART_BEAT_RESP_SIGNAL:		//heart beat response message
    		case CobikeConstants::BIKE_BIND_SIGNAL:
    			$array['command'] = CobikeConstants::PLATFORM_ACK_SIGNAL;
    			$array['devId'] = $data['serialNo'];
    			$array['datalength'] = CobikeConstants::ACK_MESSAGE_DATA_LENGTH;
    			if(!$bindpassind) {
    				$array['content'] = $reqCommand.Util::leadingZeroPadding("", 2);
    			} else {
    				$array['content'] = $reqCommand.Util::leadingZeroPadding("1", 2);
    			}
    			break;
    	}
    	
    	return self::respGenerator($array);
    }
	
    /**
     * the parser for box response message 0x60
     * @param string $content
     * @return array:
     */
    private static function commonRespParser($devId, $content)
    {
    	switch(strtoupper(substr($content, 0, 2))) {
    		case CobikeConstants::CONTROL_SIGNAL:			//控制车辆部件动作
    			$array = self::controlRespParser(substr($content, 2, 2), substr($content, 4, 2));
    			break;
    		case CobikeConstants::SET_PARA_SIGNAL:			//设置终端参数
    			$array = self::simpleRespParser(CobikeConstants::SET_PARA, substr($content, 4, 2));
    			
    			//echo "after receive set para resp signal, query the para again.\n";
    			//Gateway::sendToUid($devId . CobikeConstants::AIRPLUS, self::requestParser(CobikeConstants::QUERY_PARA_SIGNAL, $devId, CobikeConstants::EMPTY_STRING));
    			break;
    		case CobikeConstants::RECOVERY_SIGNAL:			//恢复出厂设置
    			$array = self::simpleRespParser(CobikeConstants::RECOVERY, substr($content, 4, 2));
    			break;
    		default:		//没有这样的指令
    			$array = self::simpleRespParser("", "05");
    			break;
    	}
    	
    	return $array;
    }
    
    /**
     * the parser for box response message 0x60, the corresponding request message is 0x33
     * 
     * @param string $childSignal
     * @param string $result
     * @return array
     */
    private static function controlRespParser($childSignal, $result)
    {
    	//process the child signal
    	switch(strtoupper($childSignal)) {
    		case CobikeConstants::START_CAR_SIGNAL:
    			$array['msg'] = CobikeConstants::START_CAR_MSG;
    			break;
    		case CobikeConstants::STOP_CAR_SIGNAL:
    			$array['msg'] = CobikeConstants::STOP_CAR_MSG;
    			break;
    		case CobikeConstants::FIND_CAR_SIGNAL:
    			$array['msg'] = CobikeConstants::FIND_CAR_MSG;
    			break;
    		case CobikeConstants::LOCK_CAR_SIGNAL:
    			$array['msg'] = CobikeConstants::LOCK_CAR_MSG;
    			break;
    		case CobikeConstants::BOX_RESET_SIGNAL:
    			$array['msg'] = CobikeConstants::BOX_RESET_MSG;
    			break;
    		case CobikeConstants::UNLOCK_CAR_SIGNAL:
    			$array['msg'] = CobikeConstants::UNLOCK_CAR_MSG;
    			break;
    		case CobikeConstants::UNLOCK_POWER_SIGNAL:
    			$array['msg'] = CobikeConstants::UNLOCK_POWER_MSG;
    			break;
    		default:
    			$array['code'] = CobikeConstants::FAILED_CODE;
    			$array['msg'] = "没有匹配指令";
    			return $array;
    			break;
    	}
    	
    	//process the result
    	if($result=="01") {
    		$array['code'] = CobikeConstants::PASS_CODE;
    		$array['msg'] .= CobikeConstants::PASS_MSG;
    	} else {
    		$array['code'] = CobikeConstants::FAILED_CODE;
    		if($result=="05") {
    			$array['msg'] = "指令不支持";
    		} else {
    			$array['msg'] .= CobikeConstants::FAILED_MSG;
    		}
    	}
    	
    	return $array;
    }
    
    /**
     * the parser for box response message 0x60, the corresponding request message is 0x34/0x35/0x36/0x37/0x38/0x3A/0x3B/0x52/0x55
     * @param string $command
     * @param string $result
     * @return array
     */
    private static function simpleRespParser($command, $result)
    {
    	if($result=="01") {
    		$array['code'] = CobikeConstants::PASS_CODE;
    	} else {
    		$array['code'] = CobikeConstants::FAILED_CODE;
    		if($result=="05") {
    			$array['msg'] = "指令不支持";
    		} else {
    			$array['msg'] .= CobikeConstants::FAILED_MSG;
    		}
    	}
    	
    	return $array;
    }
    
    /**
     * box request message parser
     * @param string $boxCmd
     * @param string $devId
     * @param string $content
     * @return string
     */
    private static function requestParser($boxCmd, $devId, $content)
    {
    	$array['command'] = $boxCmd;
    	$array['devId'] = $devId;
    	$array['datalength'] = Util::datalengthConvertor(strlen($content)/2);
    	$array['content'] = $content;
    	// 返回结果
    	return self::respGenerator($array);
    }
    
    /**
     * response generator
     * 
     * @param array $array
     * @return string
     */
    private static function respGenerator($array)
    {
    	return AirConstants::PROTOCAL_HEADER . $array['command'] . $array['devId'] . $array['datalength'] . $array['content'] . Util::calcCrc($array) . AirConstants::PROTOCAL_ENDER;
    }
}