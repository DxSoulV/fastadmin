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
     * @return array
     * @throws \think\exception\DbException
     * @throws \think\Exception
     */
    public function detailByQrcode($qrcode, $type, $client_id)
    {
        $communityChargeDeviceModel = new CommunityChargeDeviceModel;
        if($type=="master") {
            $detail = $communityChargeDeviceModel->getDetail(['master_qrcode_str'=>$qrcode]);
        } else if($type=="slave") {
            $detail = $communityChargeDeviceModel->getDetail(['slave_qrcode_str'=>$qrcode]);
        } else {
            $this->error("设备类型不支持");
        }
        if($detail === null) $this->error($communityChargeDeviceModel->getError());
        return $this->renderSuccess($detail);
    }

}