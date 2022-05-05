<?php

namespace app\api\controller\community\charge;

use app\common\controller\Api;
use app\api\model\CommunityChargeDevice as CommunityChargeDeviceModel;

/**
 * 小区-设备管理
 * Class Goods
 * @package app\api\controller\community\charge
 */
class Device extends Api
{
    /**
     * 获取设备详情
     * @param $serial_no
     * @return array
     * @throws \think\exception\DbException
     */
    public function detail($serial_no)
    {
        $detail = (new CommunityChargeDeviceModel)->getDetail(['serial_no'=>$serial_no]);
        if($detail === null) $this->error("获取设备详情失败");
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
        $communityChargeDeviceModel = new CommunityChargeDeviceModel;
        $detail = $communityChargeDeviceModel->getDetail(['master_qrcode_str'=>$qrcode]);
        if($detail === null) {
            $detail = $communityChargeDeviceModel->getDetail(['slave_qrcode_str'=>$qrcode]);
        }
        if($detail === null) $this->error($communityChargeDeviceModel->getError());
        return $this->renderSuccess($detail);
    }

}