<?php

namespace app\api\model;

/**
 * 距离模型
 * Class Distance
 * @package app\api\model
 */
class Distance
{
    /**
     * 根据距离排序
     * @param string $longitude
     * @param string $latitude
     * @param \think\Collection|false|\PDOStatement|string $data
     * @return array
     * @throws
     */
    public static function sortByDistance(&$data, $longitude, $latitude)
    {
        // 根据距离排序
        $list = $data;
        $sortArr = [];
        foreach ($list as &$community) {
            // 计算距离
            $distance = self::getDistance($longitude, $latitude, $community['lng'], $community['lat']);
            // 排序列
            $sortArr[] = $distance;
            $community['distance'] = $distance;
            if ($distance >= 1000) {
                $distance = bcdiv($distance, 1000, 2);
                $community['distance_unit'] = $distance . 'km';
            } else
                $community['distance_unit'] = $distance . 'm';
        }
        // 根据距离排序
        array_multisort($sortArr, SORT_ASC, $list);
        return $list;
    }

    /**
     * 获取两个坐标点的距离
     * @param $ulon
     * @param $ulat
     * @param $slon
     * @param $slat
     * @return float
     */
    private static function getDistance($ulon, $ulat, $slon, $slat)
    {
        // 地球半径
        $R = 6378137;
        // 将角度转为狐度
        $radLat1 = deg2rad($ulat);
        $radLat2 = deg2rad($slat);
        $radLng1 = deg2rad($ulon);
        $radLng2 = deg2rad($slon);
        // 结果
        $s = acos(cos($radLat1) * cos($radLat2) * cos($radLng1 - $radLng2) + sin($radLat1) * sin($radLat2)) * $R;
        // 精度
        $s = round($s * 10000) / 10000;
        return round($s);
    }

}
