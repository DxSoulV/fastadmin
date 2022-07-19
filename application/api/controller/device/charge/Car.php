<?php

namespace app\api\controller\device\charge;

use app\api\model\CommunityChargePoint as CommunityChargePointModel;
use app\api\model\CommunityTask as CommunityTaskModel;
use app\common\controller\Api;
use app\api\model\CommunityChargeDevice as CommunityChargeDeviceModel;
use app\common\model\BaseModel;
use app\common\service\charge\CarDevice as CarDeviceService;

/**
 * 汽车充电桩管理
 * Class Goods
 * @package app\api\controller\community\charge
 */
class Car extends Api
{
    /* @var CommunityChargeDeviceModel $model */
    private $model;

    /**
     * 构造方法
     * @throws \app\common\exception\BaseException
     * @throws \think\exception\DbException
     */
    public function _initialize()
    {
        parent::_initialize();
        $this->model = new CommunityChargeDeviceModel;
    }

    /**
     * 设置设备费率
     * @param $serial_no
     * @return array
     * @throws \think\exception\DbException
     * @throws \think\Exception
     */
    public function chargeset($serial_no)
    {
        $detail = $this->model->getDetail(['serial_no'=>$serial_no], true);
        if($detail === null) $this->error($this->model->getError());
        $deviceService = new CarDeviceService;
        if($deviceService->chargeSet($detail, true)) {
            return $this->renderSuccess();
        } else {
            return $this->error($deviceService->getMessage());
        }
    }

}