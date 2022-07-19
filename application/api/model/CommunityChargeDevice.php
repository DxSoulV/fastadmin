<?php

namespace app\api\model;

use app\api\model\task\TasksLog as TasksLogModel;
use app\common\enum\TaskType;
use app\common\library\helper;
use app\common\model\CommunityChargeDevice as CommunityChargeDeviceModel;
use app\api\model\Community as CommunityModel;
use app\api\model\ChargeDeviceType as ChargeDeviceTypeModel;
use app\api\model\CommunityChargePrice as CommunityChargePriceModel;
use app\api\model\CommunityCarChargePrice as CommunityCarChargePriceModel;
use app\api\model\ChargeDeviceHeartbeat as ChargeDeviceHeartbeatModel;
use app\api\model\CarChargeDeviceHeartbeat as CarChargeDeviceHeartbeatModel;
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
        'charge_device_type_id',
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
    public function getDetail($where, $withoutPort = false)
    {
        $detail = self::detail($where);
        if(empty($detail)) {
            $this->error = "设备不存在";
            return null;
        }
        $community = (new CommunityModel)->getDetail($detail['community_id']);
        $deviceType = (new ChargeDeviceTypeModel())->getDetail($detail['charge_device_type_id']);
        if(empty($deviceType)) {
            $this->error = "设备类型未设置";
            return null;
        }
        $detail['deviceType'] = $deviceType['type'];
        if(helper::isBikeChargeDevice($detail['deviceType'])) {
            $detail['price'] = (new CommunityChargePriceModel)->getDetail($community['community_charge_price_id']);
            if(empty($detail['price'])) {
                $this->error = "小区电单车桩充电价格未设置";
                return null;
            }
            $detail['ports'] = (new ChargeDeviceHeartbeatModel)->getDetail($detail['serial_no']);
            if(empty($detail['ports'])) {
                $this->error = "设备未上电激活";
                return null;
            }
            $detail['ports']['port_stat'] = str_replace("02", "00", $detail['ports']['port_stat']);   // 有充电器但未充电（用户未启动充电）
            $detail['ports']['port_stat'] = str_replace("03", "00", $detail['ports']['port_stat']);   // 有充电器但未充电（已充满电）
        } else if(helper::isCarChargeDevice($detail['deviceType'])) {
            $detail['price'] = (new CommunityCarChargePriceModel)->getDetail($community['community_car_charge_price_id']);
            if(empty($detail['price'])) {
                $this->error = "小区汽车桩充电价格未设置";
                return null;
            }
            if($withoutPort) return $detail;        // 用于汽车桩设置费率，不判断port信息
            $detail['ports'] = (new CarChargeDeviceHeartbeatModel)->getDetail($detail['serial_no']);
            if(empty($detail['ports'])) {
                $this->error = "设备未上电激活";
                return null;
            }
//            $detail['ports']['port_stat'] = str_replace("02", "00", $detail['ports']['port_stat']);   // 有充电器但未充电（用户未启动充电）
//            $detail['ports']['port_stat'] = str_replace("03", "00", $detail['ports']['port_stat']);   // 有充电器但未充电（已充满电）
        } else {
            $this->error = "设备类型不匹配";
            return null;
        }
        return $detail;
    }

    /**
     * 施工新增充电桩
     * @param $user
     * @param $task
     * @param $point
     * @param $data
     * @return false|mixed
     */
    public function add($user, $task, $point, $data)
    {
        // 验证参数是否合法
        if (empty($task)) {
            $this->error = '施工任务不存在';
            return false;
        }
        if (empty($point)) {
            $this->error = '充电点不存在';
            return false;
        }
        if($task['community_id'] != $point['community_id']) {
            $this->error = '施工权限和充电点不一致';
            return false;
        }
        if(!in_array(20, explode(",", $task['type'])) || !in_array($user['id'], explode(",", $task['users_ids']))) {
            $this->error = "无施工权限";
        }
        return $this->transaction(function () use ($user, $data) {
            // 插入数据
            $status = $this->save($data);
            // 记录施工任务日志
            TasksLogModel::add([
                'users_id' => $user['id'],
                'type' => TaskType::CREATE_CHARGE_DEVICE,
                'describe' => json_encode($data, JSON_UNESCAPED_UNICODE)
            ]);
            return $status;
        });
    }

}
