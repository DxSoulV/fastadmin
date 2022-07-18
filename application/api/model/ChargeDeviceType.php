<?php

namespace app\api\model;

use app\api\model\task\TasksLog as TasksLogModel;
use app\common\enum\TaskType;
use app\common\model\ChargeDeviceType as ChargeDeviceTypeModel;
use think\Exception;

/**
 * 小区充电点模型
 * Class CommunityChargePoint
 * @package app\api\model
 */
class ChargeDeviceType extends ChargeDeviceTypeModel
{
    /**
     * 隐藏字段
     * @var array
     */
    protected $hidden = [
        'company_id',
        'deletetime',
        'createtime',
        'updatetime',
    ];

    /**
     * 获取小区充电点列表
     * @param
     * @return bool|\PDOStatement|string|\think\Collection
     * @throws \think\db\exception\DataNotFoundException
     * @throws \think\db\exception\ModelNotFoundException
     * @throws \think\exception\DbException
     */
    public function getList()
    {
        return $this->select();
    }

    /**
     * 获取小区充电点数量
     * @return int|string
     * @throws \think\Exception
     */
    public function getCount()
    {
        return $this->count();
    }

    /**
     * @throws \think\exception\DbException
     * @throws Exception
     */
    public function getDetail($where)
    {
        $detail = self::detail($where);
        if(empty($detail)) {
            $this->error = "设备类型不存在";
            return null;
        }
        return $detail;
    }

}
