<?php

namespace app\api\controller\community\charge;

use app\api\model\CommunityChargePoint as CommunityChargePointModel;
use app\api\model\CommunityTask as CommunityTaskModel;
use app\common\controller\Api;
use app\api\model\CommunityChargeDevice as CommunityChargeDeviceModel;
use app\common\model\BaseModel;
use app\common\service\charge\CarDevice as CarDeviceService;

/**
 * 小区-设备管理
 * Class Goods
 * @package app\api\controller\community\charge
 */
class Device extends Api
{
    /* @var CommunityChargeDeviceModel $model */
    private $model;

    /* @var \app\api\model\Users $model */
    private $user;

    /**
     * 构造方法
     * @throws \app\common\exception\BaseException
     * @throws \think\exception\DbException
     */
    public function _initialize()
    {
        parent::_initialize();
        // 设置company id, 避免BaseModel无法获取company id报错
        BaseModel::$company_id = $wxConfig['company_id'];
        $this->model = new CommunityChargeDeviceModel;
        $this->user = $this->getUser();
    }

    /**
     * 获取设备详情
     * @param $serial_no
     * @return array
     * @throws \think\exception\DbException
     * @throws \think\Exception
     */
    public function detail($serial_no)
    {
        $detail = $this->model->getDetail(['serial_no'=>$serial_no]);
        if($detail === null) $this->error($this->model->getError());
        return $this->renderSuccess($detail);
    }

    /**
     * 获取设备详情 - 根据扫码qrcode获取
     * @param $qrcode
     * @param $client_id
     * @return array
     * @throws \think\exception\DbException
     * @throws \think\Exception
     */
    public function detailByQrcode($qrcode, $client_id)
    {
        $detail = $this->model->getDetail(['master_qrcode_str'=>$qrcode]);
        if($detail === null) {
            $detail = $this->model->getDetail(['slave_qrcode_str'=>$qrcode]);
        }
        if($detail === null) $this->error($this->model->getError());
        return $this->renderSuccess($detail);
    }

    /**
     * @param $task_id
     * @param $point_id
     * @param $serial_no
     * @return array|void
     * @throws \think\Exception
     * @throws \think\exception\DbException
     */
    public function add($task_id, $point_id, $serial_no)
    {
        $task = (new CommunityTaskModel)->getDetail($task_id);
        $point = (new CommunityChargePointModel)->getDetail($point_id);
        $device_mode = substr($serial_no, 6, 2) == "04" ? 10 : 20;
        $slave_qrcode_str = "";
        if($device_mode == 20) {
            $slave_qrcode_str = $serial_no;
        }
        $result = $this->model->add($this->user, $task, $point, [
            'serial_no' => $serial_no,
            'mac' => $serial_no,
            'device_mode' => $device_mode,
            'master_qrcode_str' => $serial_no,
            'slave_qrcode_str' => $slave_qrcode_str,
            'community_charge_point_id' => $point_id,
            'community_id' => $task['community_id'],
            'company_id' => $task['company_id']
        ]);
        if ($result) {
            return $this->renderSuccess();
        }
        return $this->error($this->model->getError());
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
        $detail = $this->model->getDetail(['serial_no'=>$serial_no]);
        if($detail === null) $this->error($this->model->getError());
        $deviceService = new CarDeviceService;
        if($deviceService->chargeSet($detail)) {
            return $this->renderSuccess();
        } else {
            return $this->error($deviceService->getMessage());
        }
    }

}