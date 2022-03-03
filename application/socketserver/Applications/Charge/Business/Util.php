<?php
/**
 * Util.php
 * @copyright           airzuche
 * @license             http://www.airzuche.com
 * @lastmodify          2016-3-12
 * */
namespace Charge\Business;

use GatewayWorker\Lib\Gateway;
use GatewayWorker\Lib\Db;
use Workerman\Business\AirConstants;
use Exception;

/**
 * 定时器
 * 
 * example:
 * Workerman\Lib\Timer::add($time_interval, callback, array($arg1, $arg2..));
 */
class Util 
{
    /**
     * protocal header crc value
     * @return int
     */
    public static function headerCrc() {
    	return hexdec(substr(AirConstants::PROTOCAL_HEADER, 0, 2)) ^ hexdec(substr(AirConstants::PROTOCAL_HEADER, 2, 2));
    }
    
    /**
     * leading zero padding
     * @param string $string
     * @param int $length
     * @return string
     */
    public static function leadingZeroPadding($string, $length) {
    	return str_repeat("0", $length-strlen($string)).$string;
    }
    
    /**
     * CRC decimal to hex string
     * @param array $array
     * @return string
     */
    public static function calcCrc($array)
    {
    	$dec = self::headerCrc();
    	
    	foreach ($array as $key=>$value) {
    		switch($key) {
    			case "command":
    				$dec ^= hexdec($value);
    				break;
    			case "devId":
    			case "datalength":
    			case "content":
    				$len = strlen($value);
    				for ($i=0; $i < $len; $i+=2) {
    					$dec ^= hexdec(substr($value, $i, 2));
    				}
    				break;
    		}
    	}
    	$hex = strtoupper(dechex($dec));
    	
    	return self::leadingZeroPadding($hex, 2);
    }
    
    public static function calcU16Crc($buffer)
    {
    	$length = strlen($buffer);
    	
    	$crc = 0xffff;
    	$i = 0;
    	while( $length-2*$i > 0) {
    		$crc = ( $crc >> 8) ^ (WaterConstants::$CRC16_Table[(hexdec(substr($buffer, 2* $i, 2)) ^ $crc) & 0xFF]);
    		$i++;
    	}
    	$crc = ~$crc;
    	
    	$length = strlen($crc);
    	if($length>4) {
    		$crc = substr($crc, $length-4, 4);
    	} else if($length<4) {
    		$crc = str_repeat('0', 4-$length) . $crc;
    	}
    	
    	return $crc;
    }
    
    /**
     * data length convert to hex string format
     * @param int $dec
     * @return string
     */
    public static function datalengthConvertor($dec) {
    	return self::leadingZeroPadding(dechex($dec), 4);
    }
    
    /**
     * gps du fen miao convertor
     * @param double $du
     * @param double $fen
     * @param double $pointfen
     * @return double
     */
    public static function gpsDfmConvertor($du, $fen) {
    	return $du + round($fen/60, 6);
    }
    
    /**
     * World Geodetic System ==> Mars Geodetic System
     */
    public static function wgs84_to_gcj02($wgLat, $wgLng)
    {
    	$array = array();
    	if(self::outOfChina($wgLat, $wgLng)) {
    		$array['lat'] = $wgLat;
    		$array['lng'] = $wgLng;
    		return $array;
    	}
    	
    	$dLat = self::transformLat($wgLng-105.0, $wgLat-35.0);
    	$dLng = self::transformLon($wgLng-105.0, $wgLat-35.0);
    	$radLat = $wgLat / 180.0 * AirConstants::GPS_PI;
    	$magic = sin($radLat);
    	$magic = 1 - AirConstants::GPS_EE * $magic * $magic;
    	$sqrtMagic = sqrt($magic);
    	$dLat = ($dLat * 180.0) / ((AirConstants::GPS_A * (1 - AirConstants::GPS_EE)) / ($magic * $sqrtMagic) * AirConstants::GPS_PI);
    	$dLng = ($dLng * 180.0) / (AirConstants::GPS_A / $sqrtMagic * cos($radLat) * AirConstants::GPS_PI);
    	$array['lat'] = $wgLat + $dLat;
    	$array['lng'] = $wgLng + $dLng;
    	
    	return $array;
    }
    
    private static function outOfChina($lat, $lng)
    {
    	if ($lng < 72.004 || $lng > 137.8347)
    		return true;
    	if ($lat < 0.8293 || $lat > 55.8271)
    		return true;
    	return false;
    }
    
    private static function transformLat($x, $y)
    {
    	$ret = -100.0 + 2.0 * $x + 3.0 * $y + 0.2 * $y * $y + 0.1 * $x * $y + 0.2 * sqrt(abs($x));
    	$ret += (20.0 * sin(6.0 * $x * AirConstants::GPS_PI) + 20.0 * sin(2.0 * $x * AirConstants::GPS_PI)) * 2.0 / 3.0;
    	$ret += (20.0 * sin($y * AirConstants::GPS_PI) + 40.0 * sin($y / 3.0 * AirConstants::GPS_PI)) * 2.0 / 3.0;
    	$ret += (160.0 * sin($y / 12.0 * AirConstants::GPS_PI) + 320 * sin($y * AirConstants::GPS_PI / 30.0)) * 2.0 / 3.0;
    	return $ret;
    }
    
    private static function transformLon($x, $y)
    {
    	$ret = 300.0 + $x + 2.0 * $y + 0.1 * $x * $x + 0.1 * $x * $y + 0.1 * sqrt(abs($x));
    	$ret += (20.0 * sin(6.0 * $x * AirConstants::GPS_PI) + 20.0 * sin(2.0 * $x * AirConstants::GPS_PI)) * 2.0 / 3.0;
    	$ret += (20.0 * sin($x * AirConstants::GPS_PI) + 40.0 * sin($x / 3.0 * AirConstants::GPS_PI)) * 2.0 / 3.0;
    	$ret += (150.0 * sin($x / 12.0 * AirConstants::GPS_PI) + 300.0 * sin($x / 30.0 * AirConstants::GPS_PI)) * 2.0 / 3.0;
    	return $ret;
    }
    
    /**
     * long hex string convert to dec
     * @param string $hex
     * @return double
     */
    public static function bchexdec($hex) {
    	$dec = 0;
    	//$len = strlen(ltrim($hex, '0'));
    	$len = strlen($hex);
    	for ($i = 1; $i <= $len; $i++) {
    		$dec = bcadd($dec, bcmul(strval(hexdec($hex[$i - 1])), bcpow('16', strval($len - $i))));
    	}
    	return $dec;
    }
    
    /**
     * hex to string
     * 
     * @param string $hex
     */
    public static function hexToStr($hex) {
        $string = AirConstants::EMPTY_STRING;
        for($i=0;$i<strlen($hex)-1;$i+=2) $string.=chr(hexdec($hex[$i].$hex[$i+1]));
        return  $string;
    }
    
    /**
     * string to hex
     *
     * @param string $hex
     */
    public static function strToHex($str) {
        $hex = AirConstants::EMPTY_STRING;
        for($i=0; $i<strlen($str); $i++) $hex.=dechex(ord($str[$i]));
        return strtoupper($hex);
    }
    
    /**
     * crc verification
     * @param array $array
     * @return boolean
     */
    public static function crcverify($array) {
    	$result = 0;
    	foreach ($array as $key=>$value) {
    		$value = strtoupper($value);
    		if($key=="header") {
    			$result = hexdec(substr($value, 0, 2)) ^ hexdec(substr($value, 2));
    		} else if($key!="crc" && $key!="ender") {
    			$len = strlen($value);
    			for ($i=0; $i < $len; $i+=2) {
    				$result ^= hexdec(substr($value, $i, 2));
    			}
    		}
    	}
    	 
    	if($result != hexdec($array['crc'])) {
            var_dump("the crc in server side is: ", $result);
            return false;
        }
    	 
    	return true;
    }
    
    public static function crcU16verify($array) {
    	$result = 0;
    	foreach ($array as $key=>$value) {
    		$value = strtoupper($value);
    		if($key=="header") {
    			$result = hexdec(substr($value, 0, 2)) ^ hexdec(substr($value, 2));
    		} else if($key!="crc" && $key!="ender") {
    			$len = strlen($value);
    			for ($i=0; $i < $len; $i+=2) {
    				$result ^= hexdec(substr($value, $i, 2));
    			}
    		}
    	}
    
    	if($result != hexdec($array['crc'])) return false;
    
    	return true;
    }
    
    /**
     * oil calclator
     * @param string $hex
     * @return array
     */
    public static function oilCalculator($hex) {
    	if(strtoupper($hex) == AirConstants::OIL_NOT_SUPPORT_HEX_STRING) {
    		$array['oiltype'] = AirConstants::OIL_TYPE_NOT_SUPPORT;
    		$array['oil'] = AirConstants::OIL_NOT_SUPPORT;
    	} else {
    		$dec = self::bchexdec($hex);
    		if($dec > 0x8000) {
    			$array['oiltype'] = AirConstants::OIL_TYPE_PERCENT;
    			$array['oil'] = ($dec-0x8000)/10;
    		} else {
    			$array['oiltype'] = AirConstants::OIL_TYPE_LITRE;
    			$array['oil'] = $dec/10;
    		}
    	}
    	
    	return $array;
    }
    
    /**
     * time convertor
     * @param string $string
     * @return string
     */
    public static function timeConvertor($string, $integer_ind=false) {
        $mktine = mktime((int)substr($string, 6, 2), (int)substr($string, 8, 2), (int)substr($string, 10, 2), (int)substr($string, 2, 2), (int)substr($string, 4, 2), (int)substr($string, 0, 2));
        if($integer_ind) return $mktine;
    	return date(AirConstants::YMDHIS, $mktine);
    }
    
    /**
     * box message dispatch to app handler
     * @param array $message
     * @param array $array
     * @return string
     */
    public static function boxMessageDispatcher($devId, $array, $type="") {
    	if(empty($type)) {
    		Gateway::sendToGroup($devId . AirConstants::CLIENTSIDE, $array);
    	} else {
    		Gateway::sendToGroup($devId . $type, $array);
    	}
    }
    
    /**
     * data storing base function
     *
     * @param connection $redis
     * @param string $devId
     * @param array $message
     * @param int $limit
     * @param string $table
     */
    public static function dataStoring($redis, $cachekey, $message, $limit, $table) {
        $keySize = $redis -> lLen($cachekey);
        // 如果缓存数量达到保存db条件，先将缓存存至db后删除缓存，再将新数据缓存
        if($keySize >= $limit-1) {
            $result = null;
            //存储到db, 如果保存成功，则将相关key的value list清空
            $db = Db::instance('airplus_mysql');
            $array = $redis -> lRange($cachekey, 0, -1);
            // 生成保存的sql语句
            $statement = self::statementPhaser($table, $array);
            try {
                $result = $db -> query($statement);
            } catch(Exception $e) {
                // TODO - send email notice
                var_dump(date("Y-m-d H:i:s", time()) . "：table $table data storing encounter exception, the msg is: " . $e->getMessage() . "\n");
            }
            // 清除redis list
            if($result!==null) {
                $redis -> lTrim($cachekey, 0, 0);
                $redis -> rPop($cachekey);
            }
        }
        $redis -> lPush($cachekey, serialize($message));
    }
    
    public static function cobikeDataStoring($redis, $db, $devId, $array, $table)
    {
    	try {
    		if($array['lng']>1 && $array['lat']>1) {
    			$redis -> hSet(LHCarConstants::AIRPLUS_POKEYGO_CACHE_LH_CAR_GPS_POS, $devId, json_encode($array));
    		}
//    		else if(empty($array['power']) || empty($array['mileage']) || $array['lng']<1 || $array['lat']<1) {
//    			$rediscache = $redis -> hGet(CobikeConstants::COBIKE_HASH_HEARTBEAT, $devId);
//    			if($rediscache!=false) {
//    				$heartbeat = json_decode($rediscache, true);
//    				if($array['lng']<1 || $array['lat']<1) {
//    					$redisave['lng'] = $heartbeat['lng'];
//    					$redisave['lat'] = $heartbeat['lat'];
//    				}
//    				if(empty($array['mileage'])) $redisave['mileage'] = $heartbeat['mileage'];
//    				if(empty($array['power']) || $array['power']<30) $redisave['power'] = $heartbeat['power'];
//    			}
//    			$redis -> hSet(CobikeConstants::COBIKE_HASH_HEARTBEAT, $devId, json_encode($redisave));
//    		}

            // save data to db
            $result = $db->insert(self::table_full_name($table))->cols($array)->query();

    		// 需要增加非维护状态 - 车辆线下维护的时候，需要有个开始的状态


    		/*
    		$powerpercent = self::calc_power_percent($redisave['power']);
    		if(bccomp($powerpercent, CobikeConstants::LOW_POWER_ALARM_PERCENT)==-1) {	// 低电压检测
    			$lowpowerind = $redis -> hGet(CobikeConstants::COBIKE_HASH_LOWPOWER, $devId);
    			if($lowpowerind==false) {		// 检查低电量预警是否已经上报过
    				//$bindarr = $redis -> hGetAll(CobikeConstants::COBIKE_HASH_BINDINFO);
    				//$bid = array_search($devId, $bindarr);
    				
    				$bid = $redis -> hGet(CobikeConstants::COBIKE_HASH_GPSTOBID, $devId);
    				if($bid==false) {
    					// todo log the false
    				} else {
    					$rented = $redis -> get(CobikeConstants::COBIKE_BOOKED_BIKE_PREFIX . $bid);
    					if($rented==false) {		// 检查单车是否出租中，如果未出租才上报低电量预警
    						$bikeredis = $redis -> hGet(CobikeConstants::COBIKE_HASH_BIKEINFO, $bid);
    						if($bikeredis!=false) {		// 已上线车辆才上报低电量
    							$bikeinfo = json_decode($bikeredis, true);
    							$cid = $bikeinfo['cid'];
    							$redis -> hSet(CobikeConstants::COBIKE_HASH_LOWPOWER . $cid, $bid, json_encode($redisave));
    						}
    					}
    				}
    			}
    		}
    		*/
    		
    		// GPS使用备用电池预警
    		
    		// 非法移动预警
    	} catch (Exception $e) {
    		// todo - log the exception
    		echo $e->getMessage();
    	}
    }
    
    public static function calc_power_percent($power)
    {
    	if(bccomp($power, CoBikeConstants::MIN_POWER)==-1) return 1;
    	return round(($power - CoBikeConstants::MIN_POWER) * 100 / CoBikeConstants::POWER_LENGTH, 1);
    }
    
    /**
     * mysql batch insert statement generator
     *
     * @param string $table
     * @param array $array
     */
    public static function statementPhaser($table, $array) {
        $columns = unserialize($array[0]);
        $statement = "INSERT INTO $table ( " . implode(AirConstants::DELIMITER_COMMA, self::quoteName(array_keys($columns))) . " ) VALUES ";
        $standard_length = count($columns);
        foreach ($array as $key=>$value) {
            $row = unserialize($value);
            $length = count($row);
            if($length<$standard_length) for($i=0; $i<$standard_length-$length; $i++) $row['temp'.$i] = AirConstants::EMPTY_STRING;     //如果有新增字段，那么旧的数据新增字段部分设置为空
            
            $statement .=  "( " . implode(AirConstants::DELIMITER_COMMA, self::quoteValue($table, array_values($row))) . " )" . AirConstants::DELIMITER_COMMA;
        }
        $statement = trim($statement, AirConstants::DELIMITER_COMMA);
        // 返回结果
        return $statement;
    }
    
    /**
     * mysql batch insert statement generator - used for insert encounter error message of Duplicate entry
     *
     * @param string $table
     * @param array $array
     */
    public static function statementRephaser($table, $array, $msg) {
        $columns = unserialize($array[0]);
        $statement = "INSERT INTO $table ( " . implode(AirConstants::DELIMITER_COMMA, self::quoteName(array_keys(unserialize($array[0])))) . " ) VALUES ";
        
        $standard_length = count($columns);
        foreach ($array as $key=>$value) {
            $row = unserialize($value);
            
            if(strpos($msg, (string)$row['time'])==false) {
                $length = count($row);
                if($length<$standard_length) for($i=0; $i<$standard_length-$length; $i++) $row['temp'.$i] = AirConstants::EMPTY_STRING;
                $statement .=  "( " . implode(AirConstants::DELIMITER_COMMA, self::quoteValue($table, array_values($row))) . " )" . AirConstants::DELIMITER_COMMA;
            }
        }
        $statement = trim($statement, AirConstants::DELIMITER_COMMA);
        
        return $statement;
    }
    
    /**
     * Quotes name
     *
     * @param string $name
     * @return string
     */
    public static function quoteName($name)
    {
        foreach ($name as $key=>$val) {
            $name[$key] = '`' . $val . '`';
        }
        return $name;
    }
    
    /**
     * Quotes value - format the string fields
     *
     * @param unknown $value
     * @return string
     */
    public static function quoteValue($table, $value) {
        foreach ($value as $key=>$val) {
            $value[$key] = '"' . $val . '"';
        }
        
        return $value;
    }
    
    /**
     * thread longitude parser
     *
     * @param unknown $longitude
     * @return string
     */
    public static function threadLongitudeParser($longitude) {
        return trim($longitude, '(');
    }
    
    /**
     * thread latitide parser
     *
     * @param unknown $latitude
     * @return string
     */
    public static function threadLatitudeParser($latitude)
    {
        return trim($latitude, ')');
    }
    
    public static function server_ip_parser($string, $ipind=false)
    {
    	$result = "";
    	if($ipind) {
    		$iparr = explode('.', $string);
    		foreach ($iparr as $val) {
    			$hex = dechex((int)$val);
    			if(strlen($hex)==1) $hex = "0" . $hex;
    			$result .= $hex;
    		}
    	} else {
    		$result = dechex((int)$string);
    		if(strlen($result)<4) $result = Util::leadingZeroPadding($result, 4);
    	}
    	
    	return $result;
    }
    
    public static function water_lnglat_encode($lnglat)
    {
    	$degree = intval($lnglat);
    	$fen = round(($lnglat - $degree) * 60, 4);
    	
    	$decimal = ($degree * 60 + $fen) * 30000;
    	$hex = dechex($decimal);
    	
    	if(strlen($hex)<8) $hex = Util::leadingZeroPadding($hex, 8);
    	
    	return $hex;
    }
    
    public static function water_lnglat_decode($hex)
    {
    	$decimal = Util::bchexdec($hex);
    	
    	$temp1 = $decimal/30000;	// 1352.7658
    	
    	$degree = floor($temp1 / 60);
    	
    	$fen = $temp1 % 60 + ($temp1 - intval($temp1));
    	
    	return self::gpsDfmConvertor($degree, $fen);
    }
    
    public static function table_full_name($table)
    {
    	return AirConstants::TABLE_PREFIX . $table;
    }

    public static function thread_command_generator($cmd, $business_id)
    {
        if(intval($business_id) == 0) {
             return ThreadConstants::AT_CMD_PREFIX . $cmd;
        } else {
            return ThreadConstants::AT_CMD_PREFIX . $business_id . "+" . $cmd;
        }
    }

    public static function device_info_from_redis($redis, $db, $id)
    {
        $array = array();
        // redis缓存获取
        $cacheredis = $redis->hGet(LHCarConstants::AIRPLUS_POKEYGO_HASH_DEVICE_INFO, $id);
        // redis缓存没有，从db获取
        if($cacheredis==false) {
            $cond['id'] = $id;
            $rows = $db->select(LHCarConstants::DEVICE_COLS)->from(self::table_full_name(LHCarConstants::TABLE_DEVICE))->where("id=:id")->bindValues($cond)->limit(1)->query();
            if(!empty($rows)) {
                $serial_no = $rows[0]['serial_no'];
                $redis->hSet(LHCarConstants::AIRPLUS_POKEYGO_HASH_SERIAL_INDEXTO_DEVID, $serial_no, $id);
                $array = $rows[0];
                $redis->hSet(LHCarConstants::AIRPLUS_POKEYGO_HASH_DEVICE_INFO, $id, json_encode($array));
            }
        } else {
            $rtnarr = json_decode($cacheredis, true);
            return $rtnarr;
        }
        // 返回值
        return $array;
    }

    public static function serial_index_to_devid_from_redis($redis, $db, $serial)
    {
        $devid = 0;
        // redis缓存获取
        $cacheredis = $redis->hGet(LHCarConstants::AIRPLUS_POKEYGO_HASH_SERIAL_INDEXTO_DEVID, $serial);
        // redis缓存没有，从db获取
        if($cacheredis==false) {
            $cond['serial_no'] = $serial;
            $rows = $db->select(LHCarConstants::DEVICE_COLS)->from(self::table_full_name(LHCarConstants::TABLE_DEVICE))->where("serial_no=:serial_no")->bindValues($cond)->limit(1)->query();
            if(!empty($rows)) {
                $devid = $rows[0]['id'];
                $redis->hSet(LHCarConstants::AIRPLUS_POKEYGO_HASH_SERIAL_INDEXTO_DEVID, $serial, $devid);
                $array = $rows[0];
                $redis->hSet(LHCarConstants::AIRPLUS_POKEYGO_HASH_DEVICE_INFO, $devid, json_encode($array));
            }
        } else {
            return $cacheredis;
        }
        // 返回值
        return $devid;
    }

    public static function device_id_index_to_car_id($redis, $db, $devId)
    {
        $id = 0;
        // redis缓存获取
        $cacheredis = $redis->hGet(LHCarConstants::AIRPLUS_POKEYGO_HASH_DEVICE_ID_INDEXTO_CAR_ID, $devId);
        // redis缓存没有，从db获取
        if($cacheredis==false) {
            $cond['device_id'] = $devId;
            $rows = $db->select(LHCarConstants::CARS_COLS)->from(Util::table_full_name(LHCarConstants::TABLE_CARS))->where("device_id=:device_id")->bindValues($cond)->limit(1)->query();
            if(!empty($rows)) {
                $id = $rows[0]['id'];
                $redis->hSet(LHCarConstants::AIRPLUS_POKEYGO_HASH_DEVICE_ID_INDEXTO_CAR_ID, $devId, $id);
                $array = $rows[0];
                $redis->hSet(LHCarConstants::AIRPLUS_POKEYGO_HASH_CAR_INFO, $id, json_encode($array, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
                $redis->hSet(LHCarConstants::AIRPLUS_POKEYGO_HASH_CAR_NO_INDEXTO_CAR_ID, $array['car_no'], $id);
                // 如果车辆出租中，则设置车辆租赁状态
                if($array['rented_ind']) $redis->hSet(LHCarConstants::AIRPLUS_POKEYGO_HASH_RENTED_CAR, $id, $array['users_id']);
            }
        } else {
            $redis->hSet(LHCarConstants::AIRPLUS_POKEYGO_HASH_DEVICE_ID_INDEXTO_CAR_ID, $devId, $cacheredis);
            return $cacheredis;
        }
        // 返回值
        return $id;
    }

    public static function car_info_from_redis($redis, $db, $id)
    {
        $array = array();
        // redis缓存获取
        $cacheredis = $redis->hGet(LHCarConstants::AIRPLUS_POKEYGO_HASH_CAR_INFO, $id);
        // redis缓存没有，从db获取
        if($cacheredis==false) {
            $cond['id'] = $id;
            $rows = $db->select(LHCarConstants::CARS_COLS)->from(Util::table_full_name(LHCarConstants::TABLE_CARS))->where("id=:id")->bindValues($cond)->limit(1)->query();
            if(!empty($rows)) {
                $array = $rows[0];
                $redis->hSet(LHCarConstants::AIRPLUS_POKEYGO_HASH_CAR_INFO, $id, json_encode($array, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
                $redis->hSet(LHCarConstants::AIRPLUS_POKEYGO_HASH_CAR_NO_INDEXTO_CAR_ID, $array['car_no'], $id);
                if($array['device_id'] > 0) $redis->hSet(LHCarConstants::AIRPLUS_POKEYGO_HASH_DEVICE_ID_INDEXTO_CAR_ID, $array['device_id'], $id);
                // 如果车辆出租中，则设置车辆租赁状态
                if($array['rented_ind']) $redis->hSet(LHCarConstants::AIRPLUS_POKEYGO_HASH_RENTED_CAR, $id, $array['users_id']);
            }
        } else {
            $rtnarr = json_decode($cacheredis, true);
            // 如果车辆出租中，则设置车辆租赁状态
            if($rtnarr['device_id'] > 0) $redis->hSet(LHCarConstants::AIRPLUS_POKEYGO_HASH_DEVICE_ID_INDEXTO_CAR_ID, $rtnarr['device_id'], $id);
            if($rtnarr['rented_ind']) $redis->hSet(LHCarConstants::AIRPLUS_POKEYGO_HASH_RENTED_CAR, $id, $rtnarr['users_id']);
            return $rtnarr;
        }
        // 返回值
        return $array;
    }

    public static function netpoint_info_from_redis($redis, $db, $id)
    {
        $array = [];
        // redis缓存获取
        $cacheredis = $redis->hGet(LHCarConstants::AIRPLUS_POKEYGO_HASH_NETPOINT_INFO, $id);
        // redis缓存没有，从db获取
        if($cacheredis==false) {
            $cond['id'] = $id;
            $rows = $db->select(LHCarConstants::NETPOINT_COLS)->from(Util::table_full_name(LHCarConstants::TABLE_NETPOINT))->where("id=:id")->bindValues($cond)->limit(1)->query();
            if(!empty($rows)) {
                $array = $rows[0];
                $redis->hSet(LHCarConstants::AIRPLUS_POKEYGO_HASH_NETPOINT_INFO, $id, json_encode($array, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
            }
        } else {
            $rtnarr = json_decode($cacheredis, true);
            return $rtnarr;
        }
        // 返回值
        return $array;
    }

    public static function rtnpoint_info_from_redis($redis, $db, $id)
    {
        $array = array();
        // redis缓存获取
        $cacheredis = $redis->hGet(LHCarConstants::AIRPLUS_POKEYGO_HASH_RTNPOINT_INFO, $id);
        // redis缓存没有，从db获取
        if($cacheredis==false) {
            $cond['id'] = $id;
            $rows = $db->select(LHCarConstants::RTNPOINT_COLS)->from(self::table_full_name(LHCarConstants::TABLE_RTNPOINT))->where("id=:id")->bindValues($cond)->limit(1)->query();
            if(!empty($rows)) {
                $array = $rows[0];
                $redis->hSet(LHCarConstants::AIRPLUS_POKEYGO_HASH_RTNPOINT_INFO, $id, json_encode($array, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
            }
        } else {
            $rtnarr = json_decode($cacheredis, true);
            return $rtnarr;
        }
        // 返回值
        return $array;
    }

    public static function rtnscope_list_from_redis($redis, $db, $id)
    {
        $array = [];
        // redis缓存获取
        $cacheredis = $redis->hGet(LHCarConstants::AIRPLUS_POKEYGO_HASH_RTNSCOPE_LIST, $id);
        // redis缓存没有，从db获取
        if($cacheredis==false) {
            $cond['rtnpoint_id'] = $id;
            $array = $db->select(LHCarConstants::RTNSCOPE_COLS)->from(Util::table_full_name(LHCarConstants::TABLE_RTNSCOPE))->where("rtnpoint_id=:rtnpoint_id")->bindValues($cond)->query();
            if(!empty($array)) {
                $redis->hSet(LHCarConstants::AIRPLUS_POKEYGO_HASH_RTNSCOPE_LIST, $id, json_encode($array, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
            }
        } else {
            $rtnarr = json_decode($cacheredis, true);
            return $rtnarr;
        }
        // 返回值
        return $array;
    }

    public static function efence_info_from_redis($redis, $db, $id)
    {
        $array = [];
        // redis缓存获取
        $cacheredis = $redis->hGet(LHCarConstants::AIRPLUS_POKEYGO_HASH_EFENCE_INFO, $id);
        // redis缓存没有，从db获取
        if($cacheredis==false) {
            $cond['id'] = $id;
            $rows = $db->select(LHCarConstants::EFENCE_COLS)->from(self::table_full_name(LHCarConstants::TABLE_EFENCE))->where("id=:id")->bindValues($cond)->limit(1)->query();
            if(!empty($rows)) {
                $array = $rows[0];
                $redis->hSet(LHCarConstants::AIRPLUS_POKEYGO_HASH_EFENCE_INFO, $id, json_encode($array, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
                $redis->hSet(LHCarConstants::AIRPLUS_POKEYGO_HASH_AMAP_GFID_INDEX_TO_EFENCE_ID, $array['amap_gfid'], $id);
            }
        } else {
            $rtnarr = json_decode($cacheredis, true);
            return $rtnarr;
        }
        // 返回值
        return $array;
    }

    public static function amap_gfid_index_to_efence_id_from_redis($redis, $db, $amap_gfid)
    {
        $id = 0;
        // redis缓存获取
        $cacheredis = $redis->hGet(LHCarConstants::AIRPLUS_POKEYGO_HASH_AMAP_GFID_INDEX_TO_EFENCE_ID, $amap_gfid);
        // redis缓存没有，从db获取
        if($cacheredis==false) {
            $cond['amap_gfid'] = $amap_gfid;
            $rows = $db->select(LHCarConstants::EFENCE_COLS)->from(self::table_full_name(LHCarConstants::TABLE_EFENCE))->where("amap_gfid=:amap_gfid")->bindValues($cond)->limit(1)->query();
            if(!empty($rows)) {
                $array = $rows[0];
                $id = $array['id'];
                $redis->hSet(LHCarConstants::AIRPLUS_POKEYGO_HASH_EFENCE_INFO, $id, json_encode($array, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
                $redis->hSet(LHCarConstants::AIRPLUS_POKEYGO_HASH_AMAP_GFID_INDEX_TO_EFENCE_ID, $amap_gfid, $id);
            }
        } else {
            return $cacheredis;
        }
        // 返回值
        return $id;
    }

    public static function maintainer_info_from_redis($redis, $db, $id)
    {
        $array = array();
        // redis缓存获取
        $userredis = $redis->hGet(LHCarConstants::AIRPLUS_POKEYGO_HASH_MAINTAINER_INFO, $id);
        // redis缓存没有，从db获取
        if($userredis==false) {
            $cond['id'] = $id;
            $userlist = $db->select(LHCarConstants::MAINTAINER_COLS)->from(self::table_full_name(LHCarConstants::TABLE_MAINTAINER))->where('id=:id')->bindValues($cond)->limit(1)->query();
            if(!empty($userlist)) {
                $array = $userlist[0];
                $redis->hSet(LHCarConstants::AIRPLUS_POKEYGO_HASH_MAINTAINER_INFO, $id, json_encode($array, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
            }
        } else {
            $userarr = json_decode($userredis, true);
            return $userarr;
        }
        // 返回值
        return $array;
    }

    public static function company_info_from_redis($redis, $db, $compid)
    {
        $array = array();
        // redis缓存获取
        $companyredis = $redis->hGet(LHCarConstants::AIRPLUS_POKEYGO_HASH_COMPANY_INFO, $compid);
        // redis缓存没有，从db获取
        if($companyredis==false) {
            $cond['id'] = $compid;
            $rows = $db->select(LHCarConstants::COMPANY_COLS)->from(Util::table_full_name(LHCarConstants::TABLE_COMPANY))->where("status='1' and id=:id")->bindValues($cond)->limit(1)->query();
            if(!empty($rows)) {
                $array = $rows[0];
                $redis->hSet(LHCarConstants::AIRPLUS_POKEYGO_HASH_COMPANY_INFO, $compid, json_encode($rows[0]));
            }
        } else {
            return json_decode($companyredis, true);
        }
        // 返回值
        return $array;
    }

    public static function amap_key_info_from_redis($redis, $db, $id)
    {
        $array = array();
        // redis缓存获取
        $cacheredis = $redis->hGet(LHCarConstants::AIRPLUS_POKEYGO_HASH_AMAP_KEY_INFO, $id);
        // redis缓存没有，从db获取
        if($cacheredis==false) {
            $cond['id'] = $id;
            $rows = $db->select(LHCarConstants::AMAP_KEY_COLS)->from(Util::table_full_name(LHCarConstants::TABLE_AMAPKEY))->where("id=:id")->bindValues($cond)->limit(1)->query();
            if(!empty($rows)) {
                $array = $rows[0];
                $redis->hSet(LHCarConstants::AIRPLUS_POKEYGO_HASH_AMAP_KEY_INFO, $id, json_encode($rows[0]));
            }
        } else {
            return json_decode($cacheredis, true);
        }
        // 返回值
        return $array;
    }

    public static function amap_service_info_from_redis($redis, $db, $id)
    {
        $array = array();
        // redis缓存获取
        $cacheredis = $redis->hGet(LHCarConstants::AIRPLUS_POKEYGO_HASH_AMAP_SERVICE_INFO, $id);
        // redis缓存没有，从db获取
        if($cacheredis==false) {
            $cond['id'] = $id;
            $rows = $db->select(LHCarConstants::AMAP_SERVICE_COLS)->from(Util::table_full_name(LHCarConstants::TABLE_AMAPSERVICE))->where("id=:id")->bindValues($cond)->limit(1)->query();
            if(!empty($rows)) {
                $array = $rows[0];
                $redis->hSet(LHCarConstants::AIRPLUS_POKEYGO_HASH_AMAP_SERVICE_INFO, $id, json_encode($rows[0]));
            }
        } else {
            return json_decode($cacheredis, true);
        }
        // 返回值
        return $array;
    }

    public static function wechat_subscribe_tmpl_from_redis($redis, $db, $company_id)
    {
        $array = array();
        // redis缓存获取
        $cacheredis = $redis->hGet(LHCarConstants::AIRPLUS_POKEYGO_HASH_WECHAT_SUBSCRIBE_TMPL_INFO, $company_id);
        // redis缓存没有，从db获取
        if($cacheredis==false) {
            $cond['company_id'] = $company_id;
            $list = $db->select(LHCarConstants::SUBSCRIBE_COLS)->from(Util::table_full_name(LHCarConstants::TABLE_SUBSCRIBETMPL))->where("company_id=:company_id")->bindValues($cond)->limit(1)->query();
            if(!empty($list)) {
                foreach ($list[0] as $key=>$val) $array[$key] = $val;
                $redis->hSet(LHCarConstants::AIRPLUS_POKEYGO_HASH_WECHAT_SUBSCRIBE_TMPL_INFO, $company_id, json_encode($array, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
            }
        } else {
            $rtnarr = json_decode($cacheredis, true);
            return $rtnarr;
        }
        // 返回值
        return $array;
    }

    public static function wxaccesstoken($redis, $appid, $appsecret)
    {
        $accesstoken = $redis -> get("airplus_wxsmall_accesstoken_" . $appid);
        if($accesstoken==false) {
            $url = "https://api.weixin.qq.com/cgi-bin/token?grant_type=client_credential&appid=$appid&secret=$appsecret";
            try {
                $ch = curl_init();
                curl_setopt($ch, CURLOPT_URL, $url);
                curl_setopt($ch, CURLOPT_CUSTOMREQUEST, "POST");
                curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
                curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, false);
                curl_setopt($ch, CURLOPT_USERAGENT, 'Mozilla/5.0 (compatible; MSIE 5.01; Windows NT 5.0)');
                curl_setopt($ch, CURLOPT_FOLLOWLOCATION, 1);
                curl_setopt($ch, CURLOPT_AUTOREFERER, 1);
                curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
                $result = curl_exec($ch);
                if(curl_errno($ch)) {
                    // do nothing, wait return empty string for access token
                } else {
                    $rtnarr = json_decode($result, true);
                    if($rtnarr['access_token']) {
                        $redis -> set('airplus_wxsmall_accesstoken_' . $appid, $rtnarr['access_token'], $rtnarr['expires_in'] - 600);
                        return $rtnarr['access_token'];
                    } else {
                        // do nothing, wait return empty string for access token
                    }
                }
                curl_close($ch);
            } catch(Exception $e) {
                // do nothing, wait return empty string for access token
            }
            return "";
        } else {
            return $accesstoken;
        }
    }

    public static function wx_subscribe_tmpl_notice($accesstoken, $data)
    {
        $url = "https://api.weixin.qq.com/cgi-bin/message/subscribe/send?access_token=$accesstoken";
        try {
            $ch = curl_init();
            curl_setopt($ch, CURLOPT_URL, $url);
            curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data, JSON_UNESCAPED_UNICODE));
            curl_setopt($ch, CURLOPT_CUSTOMREQUEST, "POST");
            curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
            curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, false);
            curl_setopt($ch, CURLOPT_USERAGENT, 'Mozilla/5.0 (compatible; MSIE 5.01; Windows NT 5.0)');
            curl_setopt($ch, CURLOPT_FOLLOWLOCATION, 1);
            curl_setopt($ch, CURLOPT_AUTOREFERER, 1);
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            $result = curl_exec($ch);
            $curl_errno = curl_errno($ch);
            if($curl_errno) {
                return ['errcode'=>$curl_errno, 'errmsg'=>'调用微信订阅消息发生错误, curl code: ' . $curl_errno];
            } else {
                $rtnarr = json_decode($result, true);
                curl_close($ch);
                return $rtnarr;
            }
        } catch(Exception $e) {
            return ['errcode'=>999999, 'errmsg'=>$e->getMessage()];
        }
    }

    public static function amap_webapi_invoke_processor($url="", $params=[], $post=false)
    {
        try {
            $ch = curl_init();
            curl_setopt($ch, CURLOPT_URL, $url);
            if($post) {
                curl_setopt($ch, CURLOPT_POST, 1);
                curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($params));
                curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/x-www-form-urlencoded']);
            } else {
                curl_setopt($ch, CURLOPT_CUSTOMREQUEST, "GET");
            }
            curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
            curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, false);
            curl_setopt($ch, CURLOPT_USERAGENT, 'Mozilla/5.0 (compatible; MSIE 5.01; Windows NT 5.0)');
            curl_setopt($ch, CURLOPT_FOLLOWLOCATION, 1);
            curl_setopt($ch, CURLOPT_AUTOREFERER, 1);
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            $result = curl_exec($ch);
            if(!curl_errno($ch)) {
                $rtnarr = json_decode($result, true);
                curl_close($ch);
                return $rtnarr;
            } else {
                var_dump("amap_webapi_invoke_processor curl encounter error: ", $result);
            }
        } catch(Exception $e) {
            var_dump("amap_webapi_invoke_processor curl encounter exception: " . $e->getMessage());
        }
        return false;
    }

    /**
     * 把请求要素按照“参数=参数值”的模式用“&”字符拼接成字符串
     * @param para 请求要素
     * @param sort 是否需要根据key值作升序排列
     * @param encode 是否需要URL编码
     * @return 拼接成的字符串
     */
    public static function createLinkString($para, $encode=true, $sort=false)
    {
        $linkString  = "";
        if ($sort) {
            $para = self::argSort($para);
        }
        foreach ($para as $key=>$value) {
            if ($encode){
                $value = urlencode($value);
            }
            $linkString.=$key.LHCarConstants::QSTRING_EQUAL.$value.LHCarConstants::QSTRING_SPLIT;
        }
        //去掉最后一个&字符
        $linkString = substr($linkString,0,strlen($linkString)-1);
        return "?" . $linkString;
    }

    /**
     * @param $extradata
     * @return array
     * Linghang BMS data from extra data 1A
     */
    public static function lh_extra_data_parser($extradata)
    {
        $extraarr = [];
        $datanum = hexdec(substr($extradata, 0, 2));
        $counter = 0;
        $datastr = strtolower(substr($extradata, 2));
        while($counter<$datanum) {
            $itemkey = substr($datastr, 0, 2);
            $itemlen = hexdec(substr($datastr, 2, 4));
            $extraarr[$itemkey] = substr($datastr, 6, $itemlen * 2);
            $datastr = substr($datastr, $itemlen * 2 + 6);
            $counter++;
        }
        return $extraarr;
    }

    public static function chinese_char_str_to_unicode($str)
    {
        return str_replace("5C75", "", self::strtoHex(trim(json_encode($str), '"')));
    }
}
