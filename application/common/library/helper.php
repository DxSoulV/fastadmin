<?php

namespace app\common\library;

/**
 * 工具类
 * Class helper
 * @package app\common\library
 */
class helper
{
    /**
     * 获取数组中指定的列
     * @param $source
     * @param $column
     * @return array
     */
    public static function getArrayColumn($source, $column)
    {
        $columnArr = [];
        foreach ($source as $item) {
            $columnArr[] = $item[$column];
        }
        return $columnArr;
    }

    /**
     * 获取数组中指定的列
     * @param $source
     * @param $columns
     * @return array
     */
    public static function getArrayColumns($source, $columns)
    {
        $columnArr = [];
        foreach ($source as $item) {
            $temp = [];
            foreach ($columns as $index) {
                $temp[$index] = $item[$index];
            }
            $columnArr[] = $temp;
        }
        return $columnArr;
    }

    /**
     * 把二维数组中某列设置为key返回
     * @param $source
     * @param $index
     * @return array
     */
    public static function arrayColumn2Key($source, $index)
    {
        $data = [];
        foreach ($source as $item) {
            $data[$item[$index]] = $item;
        }
        return $data;
    }

    public static function number2($number, $isMinimum = false, $minimum = 0.01)
    {
        $isMinimum && $number = max($minimum, $number);
        return round(sprintf('%.2f', $number), 2);
    }

    public static function getArrayItemByColumn($array, $column, $value)
    {
        foreach ($array as $item) {
            if ($item[$column] == $value) {
                return $item;
            }
        }
        return false;
    }

    public static function getArrayColumnSum($array, $column)
    {
        $sum = 0;
        foreach ($array as $item) {
            $sum += $item[$column] * 100;
        }
        return $sum / 100;
    }

    public static function setDataAttribute(&$source, $defaultData, $isArray = false)
    {
        if (!$isArray) $dataSource = [&$source]; else $dataSource = &$source;
        foreach ($dataSource as &$item) {
            foreach ($defaultData as $key => $value) {
                $item[$key] = $value;
            }
        }
        return $source;
    }

    public static function bcsub($leftOperand, $rightOperand, $scale = 2)
    {
        return round(\bcsub($leftOperand, $rightOperand, $scale), $scale);
    }

    public static function bcadd($leftOperand, $rightOperand, $scale = 2)
    {
        return round(\bcadd($leftOperand, $rightOperand, $scale), $scale);
    }

    public static function bcmul($leftOperand, $rightOperand, $scale = 2)
    {
        return round(\bcmul($leftOperand, $rightOperand, $scale), $scale);
    }

    public static function bcdiv($leftOperand, $rightOperand, $scale = 2)
    {
        return round(\bcdiv($leftOperand, $rightOperand, $scale), $scale);
    }

    public static function bccomp($leftOperand, $rightOperand, $scale = 2)
    {
        return \bccomp($leftOperand, $rightOperand, $scale);
    }

    public static function bcequal($leftOperand, $rightOperand, $scale = 2)
    {
        return self::bccomp($leftOperand, $rightOperand, $scale) === 0;
    }

    /**
     * 数组转义为json
     * @param array|\think\Collection $data
     * @return string
     */
    public static function jsonEncode($data)
    {
        return json_encode($data, JSON_UNESCAPED_UNICODE);
    }

    /**
     * json转义为数组
     * @param $json
     * @return array
     */
    public static function jsonDecode($json)
    {
        return json_decode($json, true);
    }

    public static function isCarChargeDevice($type)
    {
        if(substr($type, 3) == "002") return true;
    }

    public static function isBikeChargeDevice($type)
    {
        if(substr($type, 3) == "001") return true;
    }

    public static function isZHCChargeDevice($type)
    {
        if(substr($type, 0, 3) == "001") return true;
    }

    public static function isLccChargeDevice($type)
    {
        if(substr($type, 0, 3) == "002") return true;
    }

    public static function isZHCBikeChargeDevice($type)
    {
        if($type == "001001") return true;
    }

    public static function isZHCCarChargeDevice($type)
    {
        if($type == "001002") return true;
    }

    public static function isLccBikeChargeDevice($type)
    {
        if($type == "002001") return true;
    }

    public static function isLccCarChargeDevice($type)
    {
        if($type == "002002") return true;
    }

}