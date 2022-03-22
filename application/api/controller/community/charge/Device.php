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
        $detail = (new CommunityChargeDeviceModel)->getDetail($serial_no);
        if($detail === false) $this->error("获取设备详情失败");
        return $this->renderSuccess($detail);
    }

    /**
     * 获取设备详情 - 根据扫码qrcode获取
     * @param $qrcode
     * @return array
     * @throws \think\exception\DbException
     */
    public function detailByQrcode($qrcode)
    {
        // 根据qrcode获取serial_no
        $serial_no = $qrcode;
        // 获取详情
        $this->detail($serial_no);
    }

}