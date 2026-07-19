<?php

namespace app\common\model;

use think\Db;
use think\Model;

/**
 * 5G 基站工参模型
 * 表 fa_base_station_5g，存储 5G 基站工参数据
 * NCI = GNBID × 4096 + CellID（36bit 全球小区标识，最大 68719476735）
 * 重要：NCI 必须以字符串形式处理，禁止 intval()，避免精度丢失
 * 所有 NCI 计算使用 bcmath 扩展，geom 字段由 lng/lat mutator 同步生成
 */
class BaseStation5g extends Model
{

    // 表名（fa_ 前缀由 FastAdmin 自动添加）
    protected $name = 'base_station_5g';
    // 开启自动写入时间戳字段
    protected $autoWriteTimestamp = 'int';
    // 定义时间戳字段名
    protected $createTime = 'createtime';
    protected $updateTime = 'updatetime';

    // 字段类型转换（nci 保持 string 类型避免精度丢失）
    protected $type = [
        'user_id'   => 'integer',
        'gnbid'     => 'integer',
        'cellid'    => 'integer',
        'pci'       => 'integer',
        'tac'       => 'integer',
        'arfcn_ssb' => 'integer',
        'gscn'      => 'integer',
        'arfcn'     => 'integer',
        'nci'       => 'string',
        'lng'       => 'float',
        'lat'       => 'float',
    ];

    /**
     * 设置 GNBID 时用 bcmath 计算 NCI = GNBID × 4096 + CellID
     * @param mixed $value
     * @param array $data
     * @return int
     */
    public function setGnbidAttr($value, $data)
    {
        $cellid = isset($data['cellid']) ? (string)$data['cellid'] : '0';
        $this->data['nci'] = bcadd(bcmul((string)$value, '4096'), $cellid);
        return (int)$value;
    }

    /**
     * 设置 CELLID 时用 bcmath 计算 NCI = GNBID × 4096 + CellID
     * @param mixed $value
     * @param array $data
     * @return int
     */
    public function setCellidAttr($value, $data)
    {
        $gnbid = isset($data['gnbid']) ? (string)$data['gnbid'] : '0';
        $this->data['nci'] = bcadd(bcmul($gnbid, '4096'), (string)$value);
        return (int)$value;
    }

    /**
     * 手动设置 NCI 时用 bccomp 校验一致性：nci 应等于 gnbid × 4096 + cellid
     * @param mixed $value
     * @param array $data
     * @return string
     * @throws \InvalidArgumentException
     */
    public function setNciAttr($value, $data)
    {
        $value = (string)$value;
        $gnbid = isset($data['gnbid']) ? (string)$data['gnbid'] : '0';
        $cellid = isset($data['cellid']) ? (string)$data['cellid'] : '0';
        // 仅当 gnbid / cellid 至少有一个非零时才进行一致性校验
        if (bccomp($gnbid, '0') > 0 || bccomp($cellid, '0') > 0) {
            $expected = bcadd(bcmul($gnbid, '4096'), $cellid);
            if (bccomp($value, $expected) !== 0) {
                throw new \InvalidArgumentException(
                    "NCI 与 GNBID/CELLID 不一致：期望 {$expected}，实际 {$value}"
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
