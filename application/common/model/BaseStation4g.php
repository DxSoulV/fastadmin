<?php

namespace app\common\model;

use think\Db;
use think\Model;

/**
 * 4G 基站工参模型
 * 表 fa_base_station_4g，存储 4G 基站工参数据（站址、小区、覆盖、天线、空间坐标等）
 * ECI = ENBID × 256 + CellID（28bit 全球小区标识），由 mutator 自动计算
 * geom 字段由 lng/lat mutator 同步生成（SRID 4326，用于空间索引）
 */
class BaseStation4g extends Model
{

    // 表名（fa_ 前缀由 FastAdmin 自动添加）
    protected $name = 'base_station_4g';
    // 开启自动写入时间戳字段
    protected $autoWriteTimestamp = 'int';
    // 定义时间戳字段名
    protected $createTime = 'createtime';
    protected $updateTime = 'updatetime';

    // 字段类型转换
    protected $type = [
        'user_id'    => 'integer',
        'eci'        => 'integer',
        'enbid'      => 'integer',
        'cellid'     => 'integer',
        'pci'        => 'integer',
        'tac'        => 'integer',
        'earfcn'     => 'integer',
        'lng'        => 'float',
        'lat'        => 'float',
        'azimuth'    => 'float',
        'mech_tilt'  => 'float',
        'elec_tilt'  => 'float',
        'ant_height' => 'float',
    ];

    /**
     * 设置 ENBID 时自动计算并同步 ECI = ENBID × 256 + CellID
     * @param mixed $value
     * @param array $data
     * @return int
     */
    public function setEnbidAttr($value, $data)
    {
        $cellid = isset($data['cellid']) ? (int)$data['cellid'] : 0;
        $this->data['eci'] = (int)$value * 256 + $cellid;
        return (int)$value;
    }

    /**
     * 设置 CELLID 时自动计算并同步 ECI = ENBID × 256 + CellID
     * @param mixed $value
     * @param array $data
     * @return int
     */
    public function setCellidAttr($value, $data)
    {
        $enbid = isset($data['enbid']) ? (int)$data['enbid'] : 0;
        $this->data['eci'] = $enbid * 256 + (int)$value;
        return (int)$value;
    }

    /**
     * 手动设置 ECI 时校验一致性：eci 应等于 enbid × 256 + cellid
     * @param mixed $value
     * @param array $data
     * @return int
     * @throws \InvalidArgumentException
     */
    public function setEciAttr($value, $data)
    {
        $value = (int)$value;
        $enbid = isset($data['enbid']) ? (int)$data['enbid'] : 0;
        $cellid = isset($data['cellid']) ? (int)$data['cellid'] : 0;
        // 仅当 enbid / cellid 至少有一个非零时才进行一致性校验
        if ($enbid > 0 || $cellid > 0) {
            $expected = $enbid * 256 + $cellid;
            if ($value !== $expected) {
                throw new \InvalidArgumentException(
                    "ECI 与 ENBID/CELLID 不一致：期望 {$expected}，实际 {$value}"
                );
            }
        }
        return $value;
    }

    /**
     * 设置经度时同步生成 geom 字段（SRID 4326，用于空间索引）
     * @param mixed $value
     * @param array $data
     * @return float
     */
    public function setLngAttr($value, $data)
    {
        $value = (float)$value;
        $lat = isset($data['lat']) ? (float)$data['lat'] : 0.0;
        if ($value != 0 && $lat != 0) {
            $this->data['geom'] = Db::raw("ST_SRID(POINT({$value}, {$lat}), 4326)");
        }
        return $value;
    }

    /**
     * 设置纬度时同步生成 geom 字段（SRID 4326，用于空间索引）
     * @param mixed $value
     * @param array $data
     * @return float
     */
    public function setLatAttr($value, $data)
    {
        $value = (float)$value;
        $lng = isset($data['lng']) ? (float)$data['lng'] : 0.0;
        if ($value != 0 && $lng != 0) {
            $this->data['geom'] = Db::raw("ST_SRID(POINT({$lng}, {$value}), 4326)");
        }
        return $value;
    }
}
