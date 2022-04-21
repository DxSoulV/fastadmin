<?php

namespace app\api\model;

use app\common\model\CommunityChargeDevice as CommunityChargeDeviceModel;
use app\api\model\CommunityChargePrice as CommunityChargePriceModel;
use app\api\model\ChargeDeviceHeartbeat as ChargeDeviceHeartbeatModel;
use think\Exception;

/**
 * 小区充电点模型
 * Class CommunityChargeDevice
 * @package app\api\model
 */
class CommunityChargeDevice extends CommunityChargeDeviceModel
{
    /**
     * 隐藏字段
     * @var array
     */
    protected $hidden = [
        'id',
        'device_mode',
        'slave_qrcode_base',
        'master_qrcode_str',
        'slave_qrcode_str',
        'master_qrcode_path',
        'slave_qrcode_path',
        'master_qrcode_image',
        'slave_qrcode_image',
        'community_charge_point_id',
        'company_id',
        'deletetime',
        'createtime',
        'updatetime',
        'price.community_id',
        'ports.serial_no',
        'ports.deletetime',
    ];

    /**
     * @throws \think\exception\DbException
     * @throws Exception
     */
    public function getDetail($where)
    {
        $detail = self::detail($where);
        if(empty($detail)) {
            $this->error = "设备不存在";
            return null;
        }
        $detail['price'] = (new CommunityChargePriceModel)->getDetail($detail['community_id']);
        if(empty($detail['price'])) {
            $this->error = "设备价格未设置";
            return null;
        }
        $detail['ports'] = (new ChargeDeviceHeartbeatModel)->getDetail($detail['serial_no']);
        if(empty($detail['ports'])) {
            $this->error = "设备未上电激活";
            return null;
        }
        $detail['ports']['port_stat'] = str_replace("02", "00", $detail['ports']['port_stat']);   // 有充电器但未充电（用户未启动充电）
        $detail['ports']['port_stat'] = str_replace("03", "00", $detail['ports']['port_stat']);   // 有充电器但未充电（已充满电）
        return $detail;
    }

}
