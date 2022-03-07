<?php
/**
 * LHCarBoxSocketProcessor.php
 * @copyright           cywin
 * @license             http://www.air-plus.com
 * @lastmodify          2021-10-25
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
class LHCarBoxSocketProcessor
{
    /**
     * linghang cobike box socket processor
     *
     * @param string $client_id
     * @param array $message
     */
    public static function boxSocketProcessor($client_id, $message)
    {
        $command = strtoupper($message['command']);
        switch ($command) {
            case LHCarConstants::HEART_BEAT_RESP_SIGNAL:        // 车载心跳 0x80
                $startime = time();
                //根据心跳包进行client_id 和  box devId 的绑定，用于消息转发
                $devId = $message['serialNo'] . LHCarConstants::AIRCAR;
                $client_id_arr = Gateway::getClientIdByUid($devId);
                if (empty($client_id_arr)) {
                    Gateway::bindUid($client_id, $devId);
                } else if ($client_id_arr[0] != $client_id) {
                    Gateway::unbindUid($client_id_arr[0], $devId);
                    Gateway::bindUid($client_id, $devId);
                }
                try {
                    // 给box返回响应消息
                    Gateway::sendToCurrentClient(self::boxRespGenerator($message));
                    // 将数据、告警进行存储及通知处理
                    self::carDataProcess($message);
                } catch (Exception $e) {
                    var_dump("HEART_BEAT_RESP_SIGNAL exception: ", $e);
                }
                // 检测开机状态下，用户是否未关机，如果未关机，进行关机操作
//                if($result['gpstat']&64) {
//                	$redis = DbRedis::instance('lhcar_redis');
//                	$autostop = $redis -> hGet("cobike_hash_autostop", $message['serialNo']);
//                	$chgpower = $redis -> get("cobike_chgpower_" . $message['serialNo']);
//                	if($autostop!=false && $chgpower==false) {
//                		$data['command'] = LHCarConstants::LOCK_CAR;
//                		$data['devId'] = $message['serialNo'];
//                		if(Gateway::isUidOnline($devId)) {
//                			// sleep time 用于避免回复的心跳包消息 和 关机消息 同时下发，导致盒子不响应关机消息
//                			$endtime = time();
//                			$sleeptime = 1 + $startime - $endtime;
//                			if($sleeptime>0) sleep($sleeptime);
//                			Gateway::sendToUid($devId, self::boxReqParser($data));
//                		}
//                	}
//                }
                break;
            /*
             * 应答消息需要通过app worker转发给app
             * 1、通过dev id从存储的app dispatch msg中获取的app的conn id
             * 2、然后根据app的conn id获取对应的app connection，并发送回应数据
             */
            case LHCarConstants::CONTROL_RESP_SIGNAL:    // 控制指令应答 0x60
                $array = self::commonRespParser($message['serialNo'], $message['content']);
                Util::boxMessageDispatcher($message['serialNo'], $array, LHCarConstants::LHCAR);
                break;
            case LHCarConstants::QUERY_PARA_RESP_SIGNAL:  //box参数查询 0x65
                $array = self::airplusDataStoring($message);     //将数据进行存储处理
                Util::boxMessageDispatcher($message['serialNo'], $array, LHCarConstants::LHCAR);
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
            case LHCarConstants::UNLOCK_CAR:
                $string = self::requestParser(LHCarConstants::CONTROL_SIGNAL, $data['serialNo'], LHCarConstants::UNLOCK_CAR_SIGNAL . LHCarConstants::BACKUP_SIGNAL);
                break;
            case LHCarConstants::LOCK_CAR:
                $string = self::requestParser(LHCarConstants::CONTROL_SIGNAL, $data['serialNo'], LHCarConstants::LOCK_CAR_SIGNAL . LHCarConstants::BACKUP_SIGNAL);
                break;
            case LHCarConstants::STOP_POWER:
                $string = self::requestParser(LHCarConstants::CONTROL_SIGNAL, $data['serialNo'], LHCarConstants::STOP_POWER_SIGNAL . LHCarConstants::BACKUP_SIGNAL);
                break;
            case LHCarConstants::START_POWER:
                $string = self::requestParser(LHCarConstants::CONTROL_SIGNAL, $data['serialNo'], LHCarConstants::START_POWER_SIGNAL . LHCarConstants::BACKUP_SIGNAL);
                break;
            case LHCarConstants::UNLOACK_TRUNK:
                $string = self::requestParser(LHCarConstants::CONTROL_SIGNAL, $data['serialNo'], LHCarConstants::UNLOACK_TRUNK_SIGNAL . LHCarConstants::BACKUP_SIGNAL);
                break;
            case LHCarConstants::RAISE_WINDOW:
                $string = self::requestParser(LHCarConstants::CONTROL_SIGNAL, $data['serialNo'], LHCarConstants::RAISE_WINDOW_SIGNAL . LHCarConstants::BACKUP_SIGNAL);
                break;
            case LHCarConstants::RESET_BOX:
                $string = self::requestParser(LHCarConstants::CONTROL_SIGNAL, $data['serialNo'], LHCarConstants::RESET_BOX_SIGNAL . LHCarConstants::BACKUP_SIGNAL);
                break;
            case LHCarConstants::OPEN_GPS:
                $string = self::requestParser(LHCarConstants::CONTROL_SIGNAL, $data['serialNo'], LHCarConstants::OPEN_GPS_SIGNAL . LHCarConstants::BACKUP_SIGNAL);
                break;
            case LHCarConstants::CLOSE_GPS:
                $string = self::requestParser(LHCarConstants::CONTROL_SIGNAL, $data['serialNo'], LHCarConstants::CLOSE_GPS_SIGNAL . LHCarConstants::BACKUP_SIGNAL);  //设置参数需要airzuche端（app，后台）将content作为参数传递
                break;
            case LHCarConstants::FIND_CAR:
                $string = self::requestParser(LHCarConstants::CONTROL_SIGNAL, $data['serialNo'], LHCarConstants::FIND_CAR_SIGNAL . LHCarConstants::BACKUP_SIGNAL);
                break;
            case LHCarConstants::OPEN_ALARM:
                $string = self::requestParser(LHCarConstants::CONTROL_SIGNAL, $data['serialNo'], LHCarConstants::OPEN_ALARM_SIGNAL . LHCarConstants::BACKUP_SIGNAL);
                break;
            case LHCarConstants::CLOSE_ALARM:
                $string = self::requestParser(LHCarConstants::CONTROL_SIGNAL, $data['serialNo'], LHCarConstants::CLOSE_ALARM_SIGNAL . LHCarConstants::BACKUP_SIGNAL);
                break;
            case LHCarConstants::OPEN_DEFENCE:
                $string = self::requestParser(LHCarConstants::CONTROL_SIGNAL, $data['serialNo'], LHCarConstants::OPEN_DEFENCE_SIGNAL . LHCarConstants::BACKUP_SIGNAL);
                break;
            case LHCarConstants::CLOSE_DEFENCE:
                $string = self::requestParser(LHCarConstants::CONTROL_SIGNAL, $data['serialNo'], LHCarConstants::CLOSE_DEFENCE_SIGNAL . LHCarConstants::BACKUP_SIGNAL);
                break;
            case LHCarConstants::RESET_SERIAL_PORT_ONE:
                $string = self::requestParser(LHCarConstants::CONTROL_SIGNAL, $data['serialNo'], LHCarConstants::RESET_SERIAL_PORT_ONE_SIGNAL . LHCarConstants::BACKUP_SIGNAL);
                break;
            case LHCarConstants::RESET_SERIAL_PORT_TWO:
                $string = self::requestParser(LHCarConstants::CONTROL_SIGNAL, $data['serialNo'], LHCarConstants::RESET_SERIAL_PORT_TWO_SIGNAL . LHCarConstants::BACKUP_SIGNAL);
                break;
            case LHCarConstants::OPEN_POWER_LOCK:
                $string = self::requestParser(LHCarConstants::CONTROL_SIGNAL, $data['serialNo'], LHCarConstants::OPEN_POWER_LOCK_SIGNAL . LHCarConstants::BACKUP_SIGNAL);
                break;
            case LHCarConstants::STOP_AND_WARNING:
                $string = self::requestParser(LHCarConstants::CONTROL_SIGNAL, $data['serialNo'], LHCarConstants::STOP_AND_WARNING_SIGNAL . LHCarConstants::BACKUP_SIGNAL);
                break;
            case LHCarConstants::ONLY_WARNING:
                $string = self::requestParser(LHCarConstants::CONTROL_SIGNAL, $data['serialNo'], LHCarConstants::ONLY_WARNING_SIGNAL . LHCarConstants::BACKUP_SIGNAL);
                break;
            case LHCarConstants::STOP_AND_OUTVALID:
                $string = self::requestParser(LHCarConstants::CONTROL_SIGNAL, $data['serialNo'], LHCarConstants::STOP_AND_OUTVALID_SIGNAL . LHCarConstants::BACKUP_SIGNAL);
                break;
            case LHCarConstants::START_AND_TIP:
                $string = self::requestParser(LHCarConstants::CONTROL_SIGNAL, $data['serialNo'], LHCarConstants::START_AND_TIP_SIGNAL . LHCarConstants::BACKUP_SIGNAL);
                break;
            case LHCarConstants::STOP_AND_TIP:
                $string = self::requestParser(LHCarConstants::CONTROL_SIGNAL, $data['serialNo'], LHCarConstants::STOP_AND_TIP_SIGNAL . LHCarConstants::BACKUP_SIGNAL);
                break;
            // set box parameter
            case LHCarConstants::SET_PARA:
                $string = self::requestParser(LHCarConstants::SET_PARA_SIGNAL, $data['serialNo'], $data['content']);
                break;
            // recovery box to factory status
            case LHCarConstants::RECOVERY:
                $string = self::requestParser(LHCarConstants::RECOVERY_SIGNAL, $data['serialNo']);
                break;
            case LHCarConstants::RMV_ALARM:
                $string = self::requestParser(LHCarConstants::RMV_ALARM_SIGNAL, $data['serialNo']);
                break;
            case LHCarConstants::SHORTMSG:
                $string = self::requestParser(LHCarConstants::SHORTMSG_SIGNAL, $data['serialNo'], $data['content']);
                break;
            case LHCarConstants::SNAPSHOT:
                $string = self::requestParser(LHCarConstants::SNAPSHOT_SIGNAL, $data['serialNo'], $data['content']);
                break;
            case LHCarConstants::TIMER_SNAPSHOT:
                $string = self::requestParser(LHCarConstants::TIMER_SNAPSHOT_SIGNAL, $data['serialNo'], $data['content']);
                break;
            case LHCarConstants::QUERY_BLE:
                $string = self::requestParser(LHCarConstants::QUERY_BLE_SIGNAL, $data['serialNo']);
                break;
            case LHCarConstants::TRANSFER_DATA:
                $string = self::requestParser(LHCarConstants::TRANSFER_DATA_SIGNAL, $data['serialNo'], $data['content']);
                break;
        }
        var_dump("the converted app cmd is: " . $string);
        return $string;
    }

    private static function carDataProcess($message)
    {
        $redis = DbRedis::instance('lhcar_redis');
        $db = DB::instance('lhcar_mysql');
        switch (strtoupper($message['command'])) {
            case LHCarConstants::HEART_BEAT_RESP_SIGNAL:
                $array = self::heartbeatDataParser($message['serialNo'], $message['content']);
                // 心跳数据存db
                self::heartbeatDataStoring($redis, $db, $message['serialNo'], $array);
                // 电子围栏检测 / 非法移车检测
                $checkarr = self::efenceIllegalMoveProcessor($redis, $db, $array);
                var_dump($checkarr);
                // 告警状态处理
                self::heartbeatAlarmProcesser($redis, $db, $array, $checkarr['illegalMove']);
                if(strpos(DomainConfig::domain, "stage.")===false && strpos(DomainConfig::domain, "dev.")===false) {
                    $alarmInd = false;
                    // 发送告警信息逻辑处理
                    $boxMsg['serialNo'] = $message['serialNo'];
                    $boxMsg['command'] = LHCarConstants::SHORTMSG;
                    if($checkarr['illegalMove']) {
                        $boxMsg['content'] = Util::chinese_char_str_to_unicode(LHCarConstants::ILLEGAL_MOVE_WARN_MSG);
                        $alarmInd = true;
                    } else if($checkarr['goWarningArea']) {
                        if($checkarr['stopPowerInd']) {
                            $redis->hSet(LHCarConstants::AIRPLUS_POKEYGO_HASH_GO_WRANING_AREA_CANNOT_START_CAR, $message['serialNo'], 1);
                            $boxMsg['command'] = LHCarConstants::STOP_AND_WARNING;
                        } else {
                            $boxMsg['command'] = LHCarConstants::ONLY_WARNING;
                        }
                        $alarmInd = true;
                    } else if($checkarr['leftVaildArea']) {
                        $boxMsg['content'] = Util::chinese_char_str_to_unicode(LHCarConstants::LEFT_VALID_EFENCE_WARN_MSG);
                        $alarmInd = true;
                    }
                    // 给box发送指令 控制/调度
                    if($alarmInd) {
                        usleep(800000);
                        Gateway::sendToCurrentClient(self::boxReqParser($boxMsg));
                    }
                    /*
                    // 发送告警信息
                    $alarmInd = false;
                    $boxMsg['serialNo'] = $message['serialNo'];
                    $boxMsg['command'] = LHCarConstants::SHORTMSG;
                    if($checkarr['illegalMove']) {
                        $boxMsg['content'] = Util::chinese_char_str_to_unicode(LHCarConstants::ILLEGAL_MOVE_WARN_MSG);
                        $alarmInd = true;
                    } else if($checkarr['goWarningArea']) {
                        $boxMsg['content'] = Util::chinese_char_str_to_unicode(LHCarConstants::GOING_WARNING_EFENCE_WARN_MSG);
                        $alarmInd = true;
                    } else if($checkarr['leftVaildArea']) {
                        $boxMsg['content'] = Util::chinese_char_str_to_unicode(LHCarConstants::LEFT_VALID_EFENCE_WARN_MSG);
                        $alarmInd = true;
                    }
                    // 给box发送断电指令
                    if($checkarr['stopPowerInd']) {
                        $redis->hSet(LHCarConstants::AIRPLUS_POKEYGO_HASH_GO_WRANING_AREA_CANNOT_START_CAR, $message['serialNo'], 1);
                        $stopMsg['serialNo'] = $message['serialNo'];
                        $stopMsg['command'] = LHCarConstants::STOP_POWER;
                        Gateway::sendToCurrentClient(self::boxReqParser($stopMsg));
                        usleep(500000);
                    }
                    // 给box发送调度指令 报警
                    if($alarmInd) Gateway::sendToCurrentClient(self::boxReqParser($boxMsg));
                    */
                }
                break;
        }
        return $array;
    }

    private static function efenceIllegalMoveProcessor($redis, $db, $array)
    {
        $result = [
            'illegalMove' => 0,
            'leftVaildArea' => 0,
            'goWarningArea' => 0,
            'stopPowerInd' => 0
        ];
        $device_id = Util::serial_index_to_devid_from_redis($redis, $db, $array['serial_no']);
        $cars_id = Util::device_id_index_to_car_id($redis, $db, $device_id);
        if($cars_id > 0) {
            $carsarr = Util::car_info_from_redis($redis, $db, $cars_id);
            $rtnpointarr = Util::rtnpoint_info_from_redis($redis, $db, $carsarr['rtnpoint_id']);
            // 如果车辆租用中检测电子围栏
            var_dump("车辆租赁状态：" . $carsarr['rented_ind']);
            if($carsarr['rented_ind']) {
                $checkrtn = self::efenceChecker($redis, $db, $rtnpointarr, $array);
                if($checkrtn & 0x11) {
                    $result['goWarningArea'] = 1;
                    $result['stopPowerInd'] = 1;
                } else if($checkrtn & 0x10) {
                    $result['goWarningArea'] = 1;
                } else if($checkrtn & 0x01) {
                    $result['leftVaildArea'] = 1;
                }
            }
            // 否则，检测车辆是否在还车点被非法移动
            else {
                $result['illegalMove'] = self::illegalMoveChecker($redis, $db, $rtnpointarr, $array);
            }
        } else {
            var_dump($array['serial_no'] . "设备未绑定车辆，efence检测退出");
        }
        return $result;
    }

    private static function efenceChecker($redis, $db, $rtnpointarr, $array)
    {
        $result = 0x00;
        if(!empty($rtnpointarr['netpoint_id'])) {
            $netpointarr = Util::netpoint_info_from_redis($redis, $db, $rtnpointarr['netpoint_id']);
            if(!empty($netpointarr['efence_ids'])) {
                $efenceidarr = explode(",", $netpointarr['efence_ids']);
                $amap_keys = [];
                $amap_services = [];
                $valid_gfids = [];
                $warning_gfids = [];
                foreach ($efenceidarr as $item) {
                    $efencearr = Util::efence_info_from_redis($redis, $db, $item);
                    if(empty($efencearr)) continue;
                    $amapservicearr = Util::amap_service_info_from_redis($redis, $db, $efencearr['amapservice_id']);
                    $amapkeyarr = Util::amap_key_info_from_redis($redis, $db, $amapservicearr['amapkey_id']);
                    $amap_keys_search_index = array_search($amapkeyarr['apikey'], $amap_keys);
                    if($amap_keys_search_index === false) {
                        // 新的map key
                        $amap_keys[] = $amapkeyarr['apikey'];
                        $amap_services[] = $amapservicearr['amap_sid'];
                        $amap_keys_search_index = count($amap_keys) - 1;
                        $amap_service_search_index = count($amap_services) - 1;
                    } else {
                        // 老的map key
                        $amap_service_search_index = array_search($amapservicearr['amap_sid'], $amap_services);
                        if($amap_service_search_index === false) {
                            // 新的map service
                            $amap_services[] = $amapservicearr['amap_sid'];
                            $amap_service_search_index = count($amap_services) - 1;
                        }
                    }
                    if($efencearr['fence_type'] == 1) {
                        $valid_gfids[$amap_keys_search_index][$amap_service_search_index][] = $efencearr['amap_gfid'];
                    } else if($efencearr['fence_type'] == 2) {
                        $warning_gfids[$amap_keys_search_index][$amap_service_search_index][] = $efencearr['amap_gfid'];
                    }
                }
//                var_dump($valid_gfids);
//                var_dump($warning_gfids);
                // 检测是否进入告警区域
                $url = LHCarConstants::AMAP_TRACK_DOMAIN . LHCarConstants::AMAP_TRACK_GEFENCE_POS_CHECK;
                $location = $array['lng'] . "," . $array['lat'];
                if(!empty($warning_gfids)) {
                    for($i = 0; $i < count($warning_gfids); $i++) {
                        for($j = 0; $j < count($warning_gfids[$i]); $j++) {
                            $amapreq['key'] = $amap_keys[$i];
                            $amapreq['sid'] = $amap_services[$j];
                            $amapreq['location'] = $location;
                            $seqgifdsarr = $warning_gfids[$i][$j];
                            sort($seqgifdsarr);
                            $amapreq['gfids'] = implode(",", $seqgifdsarr);
                            $amaprtn = Util::amap_webapi_invoke_processor($url . Util::createLinkString($amapreq));
                            if($amaprtn !== false) {
                                $amapinarr = array_column($amaprtn['data']['results'], 'in');
                                if(in_array(1, $amapinarr)) {
                                    $searchkeyarr = array_keys($amapinarr, 1);
                                    foreach ($searchkeyarr as $item) {
                                        $efenceId = Util::amap_gfid_index_to_efence_id_from_redis($redis, $db, $seqgifdsarr[$item]);
                                        $alarmefencearr = Util::efence_info_from_redis($redis, $db, $efenceId);
                                        if($alarmefencearr['go_warning_stop']==2) return 0x11;
                                    }
                                    return 0x10;
                                }
                            }
                        }
                    }
                }
                // 检测是否不在有效区域
                if(!empty($valid_gfids)) {
                    $amapinarr = [];
                    for($i = 0; $i < count($valid_gfids); $i++) {
                        for($j = 0; $j < count($valid_gfids[$i]); $j++) {
                            $amapreq['key'] = $amap_keys[$i];
                            $amapreq['sid'] = $amap_services[$j];
                            $amapreq['location'] = $location;
                            $amapreq['gfids'] = implode(",", $valid_gfids[$i][$j]);
                            $amaprtn = Util::amap_webapi_invoke_processor($url . Util::createLinkString($amapreq));
                            if($amaprtn !== false) {
                                $amapinarr = array_merge($amapinarr, array_column($amaprtn['data']['results'], 'in'));
                            }
                        }
                    }
                    if(!in_array(1, $amapinarr)) return 0x01;
                }
            } else {
                var_dump($array['serial_no'] . "设备安装的车辆所在的还车点的网点未设置电子围栏，efence检测退出");
            }
        } else {
            var_dump($array['serial_no'] . "设备安装的车辆所在的还车点未设置网点，efence检测退出");
        }
        return $result;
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
        $lat = Util::gpsDfmConvertor((double)substr($content, 12, 2), round((double)substr($content, 14, 6) / 10000, 4));
        $lng = Util::gpsDfmConvertor((double)substr($content, 20, 3), round((double)substr($content, 23, 5) / 1000, 3));
        $array = Util::wgs84_to_gcj02($lat, $lng);
        // process time
        $array['time'] = substr($content, 0, 12) == "000000000000" ? 0 : Util::timeConvertor(substr($content, 0, 12), true);
        $array['gpstat'] = substr($content, 40, 2);
        //process the device id
        $array['serial_no'] = $devId;
        // process the data fields
        $array['speed'] = Util::bchexdec(substr($content, 28, 4));
        $array['altitude'] = Util::bchexdec(substr($content, 32, 4));
        $array['height'] = Util::bchexdec(substr($content, 36, 4));
        $array['mileage'] = intval(ltrim(substr($content, 42, 6), '0'));
        $array['carstat'] = substr($content, 48, 8);
        $array['alarmstat'] = substr($content, 56, 8);
        $array['extradata'] = substr($content, 64);
        $array['systime'] = time();
//        var_dump("the lh car box heartbeat data parser result is: ");
//        var_dump($array);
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
        Util::cobikeDataStoring($redis, $db, $devId, $message, LHCarConstants::TABLE_HEARTBEAT);
    }

    /**
     * box response message generator
     * @param array $data
     * @return string
     */
    private static function boxRespGenerator($data)
    {
        $reqCommand = strtoupper($data['command']);
        switch ($reqCommand) {
            case LHCarConstants::HEART_BEAT_RESP_SIGNAL:        //heart beat response message
                $array['command'] = LHCarConstants::PLATFORM_ACK_SIGNAL;
                $array['devId'] = $data['serialNo'];
                $array['datalength'] = LHCarConstants::ACK_MESSAGE_DATA_LENGTH;
                $array['content'] = $reqCommand . "00";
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
        switch (strtoupper(substr($content, 0, 2))) {
            case LHCarConstants::CONTROL_SIGNAL:            //控制车辆部件动作
                $array = self::controlRespParser(substr($content, 2, 2), substr($content, 4, 2));
                break;
            case LHCarConstants::SET_PARA_SIGNAL:            //设置终端参数
                $array = self::simpleRespParser(LHCarConstants::SET_PARA, substr($content, 4, 2));
                //echo "after receive set para resp signal, query the para again.\n";
                //Gateway::sendToUid($devId . LHCarConstants::AIRPLUS, self::requestParser(LHCarConstants::QUERY_PARA_SIGNAL, $devId, LHCarConstants::EMPTY_STRING));
                break;
            case LHCarConstants::RECOVERY_SIGNAL:            //恢复出厂设置
                $array = self::simpleRespParser(LHCarConstants::RECOVERY, substr($content, 4, 2));
                break;
            default:        //没有这样的指令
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
        switch (strtoupper($childSignal)) {
            case LHCarConstants::UNLOCK_CAR_SIGNAL:
                $array['msg'] = LHCarConstants::UNLOCK_CAR_MSG;
                break;
            case LHCarConstants::LOCK_CAR_SIGNAL:
                $array['msg'] = LHCarConstants::LOCK_CAR_MSG;
                break;
            case LHCarConstants::STOP_POWER_SIGNAL:
                $array['msg'] = LHCarConstants::STOP_POWER_MSG;
                break;
            case LHCarConstants::START_POWER_SIGNAL:
                $array['msg'] = LHCarConstants::START_POWER_MSG;
                break;
            case LHCarConstants::UNLOACK_TRUNK_SIGNAL:
                $array['msg'] = LHCarConstants::UNLOACK_TRUNK_MSG;
                break;
            case LHCarConstants::RAISE_WINDOW_SIGNAL:
                $array['msg'] = LHCarConstants::RAISE_WINDOW_MSG;
                break;
            case LHCarConstants::RESET_BOX_SIGNAL:
                $array['msg'] = LHCarConstants::RESET_BOX_MSG;
                break;
            case LHCarConstants::OPEN_GPS_SIGNAL:
                $array['msg'] = LHCarConstants::OPEN_GPS_MSG;
                break;
            case LHCarConstants::CLOSE_GPS_SIGNAL:
                $array['msg'] = LHCarConstants::CLOSE_GPS_MSG;
                break;
            case LHCarConstants::FIND_CAR_SIGNAL:
                $array['msg'] = LHCarConstants::FIND_CAR_MSG;
                break;
            case LHCarConstants::OPEN_ALARM_SIGNAL:
                $array['msg'] = LHCarConstants::OPEN_ALARM_MSG;
                break;
            case LHCarConstants::CLOSE_ALARM_SIGNAL:
                $array['msg'] = LHCarConstants::CLOSE_ALARM_MSG;
                break;
            case LHCarConstants::OPEN_DEFENCE_SIGNAL:
                $array['msg'] = LHCarConstants::OPEN_DEFENCE_MSG;
                break;
            case LHCarConstants::CLOSE_DEFENCE_SIGNAL:
                $array['msg'] = LHCarConstants::CLOSE_DEFENCE_MSG;
                break;
            case LHCarConstants::RESET_SERIAL_PORT_ONE_SIGNAL:
                $array['msg'] = LHCarConstants::RESET_SERIAL_PORT_ONE_MSG;
                break;
            case LHCarConstants::RESET_SERIAL_PORT_TWO_SIGNAL:
                $array['msg'] = LHCarConstants::RESET_SERIAL_PORT_TWO_MSG;
                break;
            case LHCarConstants::OPEN_POWER_LOCK_SIGNAL:
                $array['msg'] = LHCarConstants::OPEN_POWER_LOCK_MSG;
                break;
            default:
                $array['code'] = LHCarConstants::FAILED_CODE;
                $array['msg'] = "没有匹配指令";
                return $array;
                break;
        }
        // process the result
        if ($result == "01") {
            $array['code'] = LHCarConstants::PASS_CODE;
            $array['msg'] .= LHCarConstants::PASS_MSG;
        } else {
            $array['code'] = LHCarConstants::FAILED_CODE;
            if ($result == "05") {
                $array['msg'] = "指令不支持";
            } else {
                $array['msg'] .= LHCarConstants::FAILED_MSG;
            }
        }
        // return result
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
        if ($result == "01") {
            $array['code'] = LHCarConstants::PASS_CODE;
        } else {
            $array['code'] = LHCarConstants::FAILED_CODE;
            if ($result == "05") {
                $array['msg'] = "指令不支持";
            } else {
                $array['msg'] .= LHCarConstants::FAILED_MSG;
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
    private static function requestParser($boxCmd, $devId, $content = "")
    {
        $array['command'] = $boxCmd;
        $array['devId'] = $devId;
        $array['datalength'] = Util::datalengthConvertor(strlen($content) / 2);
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

    /**
     * 告警状态预警
     */
    private static function heartbeatAlarmProcesser($redis, $db, $array, $illegaMove = 0)
    {
        $add = [];
        $alarmarr = [];
        // 低电压预警
        $extradataarr = Util::lh_extra_data_parser($array['extradata']);
        if (key_exists('1a', $extradataarr)) {
            $powerstr = substr($extradataarr['1a'], 0, 4);
            $leftpower = hexdec($powerstr) / 10;
            $lowpower_alarmed_ind = $redis->hGet(LHCarConstants::AIRPLUS_POKEYGO_HASH_LH_CAR_LOW_POWER_ALARMED_IND, $array['serial_no']);
            if (!$lowpower_alarmed_ind && bccomp($leftpower, LHCarConstants::LH_FOURCIRCLE_LOW_POWER_ALARM_THREAD, 1) <= 0) {
                $alarmarr[] = LHCarConstants::LOW_POWER_ALARM_MSG . $leftpower . "V";
                $add['powerstat'] = $powerstr;
            }
        }
        // 告警状态第一字节
        $alarmstat1 = hexdec(substr($array['alarmstat'], 0, 2));
        foreach (LHCarConstants::$ALATM_STATUS as $key => $item) {
            if ($item & $alarmstat1) $alarmarr[] = LHCarConstants::$ALATM_MSG_1[$key];
        }
        // 告警状态第二字节
        $alarmstat2 = hexdec(substr($array['alarmstat'], 2, 2));
        if ($alarmstat2 & LHCarConstants::$ALATM_STATUS[4]) $alarmarr[] = LHCarConstants::$ALATM_MSG_2[4];
        // 告警状态第三字节
        $alarmstat3 = hexdec(substr($array['alarmstat'], 4, 2));
        if ($alarmstat3 & LHCarConstants::$ALATM_STATUS[0]) $alarmarr[] = LHCarConstants::$ALATM_MSG_3[0];
        if ($alarmstat3 & LHCarConstants::$ALATM_STATUS[3]) $alarmarr[] = LHCarConstants::$ALATM_MSG_3[3];
        // 非法移动判断
        if($illegaMove) $alarmarr[] = "车辆非法移动";
        if (!empty($alarmarr)) {
            $alarmstr = implode(",", $alarmarr);
            $device_id = Util::serial_index_to_devid_from_redis($redis, $db, $array['serial_no']);
            $cars_id = Util::device_id_index_to_car_id($redis, $db, $device_id);
            if($cars_id > 0) {
                $carsarr = Util::car_info_from_redis($redis, $db, $cars_id);
                $rtnpointarr = Util::rtnpoint_info_from_redis($redis, $db, $carsarr['rtnpoint_id']);
                if (!empty($rtnpointarr['maintainer_ids'])) {
                    // 写告警数据入db
                    $add['company_id'] = $carsarr['company_id'];
                    $add['serial_no'] = $array['serial_no'];
                    $add['car_no'] = $carsarr['car_no'];
                    $add['carstat'] = $array['carstat'];
                    $add['alarmstat'] = $array['alarmstat'];
                    $add['alarmstr'] = $alarmstr;
                    $add['createtime'] = $add['updatetime'] = time();
                    $add['devtime'] = $array['time'];
                    $add['maintainer_ids'] = $rtnpointarr['maintainer_ids'];
                    $add['status'] = 1;
                    $temp = $db->insert(Util::table_full_name(LHCarConstants::TABLE_ALARM))->cols($add)->query();
                    if($temp == null) {
                        // do nothing
                    } else {
                        if(key_exists('powerstat', $add)) {
                            $redis->hSet(LHCarConstants::AIRPLUS_POKEYGO_HASH_LH_CAR_LOW_POWER_ALARMED_IND, $array['serial_no'], 1);
                        }
                    }
                    // 给maintainer推送微信消息
                    $companyarr = Util::company_info_from_redis($redis, $db, $carsarr['company_id']);
                    $subscribepararr['company_id'] = $carsarr['company_id'];
                    $subscribepararr['rtnpoint_id'] = $rtnpointarr['id'];
                    $subscribepararr['serial_no'] = $array['serial_no'];
                    $subscribepararr['car_no'] = $carsarr['car_no'];
                    $subscribepararr['alarm_msg'] = $alarmstr;
                    $subscribepararr['alarm_time'] = date("Y-m-d H:i:s", $add['createtime']);
                    // 推送消息给运维人员
                    $wx_access_token = Util::wxaccesstoken($redis, $companyarr['wxappid_maintain'], $companyarr['wxappsecret_maintain']);
                    $maintainer_idarr = explode(",", $rtnpointarr['maintainer_ids']);
                    foreach ($maintainer_idarr as $item) {
                        $subscribepararr['maintainer_id'] = $item;
                        $subdata = self::box_alarm_notify_maintain_parser($redis, $db, $subscribepararr);
                        $result = Util::wx_subscribe_tmpl_notice($wx_access_token, $subdata);
                        if($result['errcode']!=0) {
                            var_dump("设备告警通知运维失败：", $result, $subdata);
                        } else {
//                        var_dump("设备告警通知运维成功：", $result, $subdata);
                        }
                    }
                } else {
                    var_dump("设备告警通知运维失败：还车点运维人员未设置: ", $rtnpointarr['maintainer_ids']);
                }
            } else {
                var_dump("设备告警通知运维失败：设备未绑定车辆，设备serial_no: " . $array['serial_no'] . ", device_id: " . $device_id);
            }
        }
    }

    /**
     * 还车通知运维
     *
     * @param $redis
     * @param $db
     * @param $orderarr
     * @return array
     */
    private static function box_alarm_notify_maintain_parser($redis, $db, $array)
    {
        // 获取该企业的wechat subscribe tmpl
        $tmplarr = Util::wechat_subscribe_tmpl_from_redis($redis, $db, $array['company_id']);
        // 获取还车点信息
        $rtnpointarr = Util::rtnpoint_info_from_redis($redis, $db, $array['rtnpoint_id']);
        // 获取maintainer信息
        $maintainerarr = Util::maintainer_info_from_redis($redis, $db, $array['maintainer_id']);
        // 组装
        $data['touser'] = $maintainerarr['openid'];
        $data['template_id'] = $tmplarr['box_alarm_remind_tmpl'];      // 用户还车通知运维订阅消息ID
        $data['page'] = "pages/index/index";
        $data['data']['character_string11']['value'] = $array['serial_no'];
        $data['data']['thing14']['value'] = $array['car_no'];
        $data['data']['thing4']['value'] = $rtnpointarr['name'];
        $data['data']['thing16']['value'] = $array['alarm_msg'];
        $data['data']['time10']['value'] = $array['alarm_time'];
        if (strpos(DomainConfig::domain, 'dev.') !== false) {
            $data['data']['thing4']['value'] .= "(dev)";
            $data['miniprogram_state'] = 'developer';                       // developer, trial, formal
        } else if (strpos(DomainConfig::domain, 'stage.') !== false) {
            $data['data']['thing4']['value'] .= "(stage)";
            $data['miniprogram_state'] = 'trial';                       // developer, trial, formal
        }
        return $data;
    }

    /**
     * @param $redis
     * @param $db
     * @param $rtnpointarr
     * @param $array
     * @return void
     *
     * 按照还车点是否可以还车逻辑来判断车辆是否非法移动
     *
     */
    private static function illegalMoveChecker($redis, $db, $rtnpointarr, $array)
    {
        $in_scope_ind = false;
        // 根据经纬度获取还车位置的rtngeostr
        $rtngeostr = geohash_encode($array['lat'], $array['lng'], LHCarConstants::RTNSCOPE_GEOSTR_PRECISION);
        // 获取车辆支持的还车点列表
        if($rtnpointarr['multi_rtn_ind']) {     // 支持多点还车
            $cond['netpoint_id'] = $rtnpointarr['netpoint_id'];
            $rtnpointlist = $db->select(LHCarConstants::RTNPOINT_COLS)->from(Util::table_full_name(LHCarConstants::TABLE_RTNPOINT))->where("netpoint_id=:netpoint_id")->bindValues($cond)->query();
        }
        else {                                  // 不支持多点还车
            $rtnpointlist = [0 => $rtnpointarr];
        }
        // 校验车辆经纬度geostr是否在还车范围
        foreach ($rtnpointlist as $rplval) {
            $rtnscopelist = Util::rtnscope_list_from_redis($redis, $db, $rplval['id']);
            foreach ($rtnscopelist as $rslval) {
                if(strcmp($rtngeostr, $rslval['geostr'])==0) {
                    $in_scope_ind = true;
                    break;
                }
            }
            if($in_scope_ind) break;
        }
        return $in_scope_ind ? 0 : 1;
    }
}