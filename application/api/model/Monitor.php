<?php

namespace app\api\model;

use app\api\model\CommunityAuthority as CommunityAuthorityModel;
use app\api\model\CommunityMonitorLabel as CommunityMonitorLabelModel;
use app\api\model\CommunityMonitorPoint as CommunityMonitorPointModel;
use app\api\model\monitor\AlarmLog;
use app\api\model\Users as UsersModel;
use app\common\exception\BaseException;
use app\common\library\RedisKey;
use app\common\library\Upload;
use app\common\model\Monitor as MonitorModel;
use app\common\service\Message as MessageService;
use think\Exception;

/**
 * 监控模型类
 * Class Monitor
 * @package app\api\model
 */
class Monitor extends MonitorModel
{
    /**
     * 隐藏字段
     * @var array
     */
    protected $hidden = [
        'company_id',
        'deletetime',
        'createtime',
        'updatetime'
    ];

    /**
     * 获取充值列表
     * @return CommunityChargePrice|null
     * @throws \think\exception\DbException
     */
    public function getList()
    {
        return self::lists();
    }

    /**
     * 个人中心菜单列表
     * @return array
     */
    public function getMenus()
    {
        $menus = [
            'coupon' => [
                'name' => '会员中心',
                'url' => 'pages/coupon/coupon',
                'icon' => 'vip'
            ],
            'my_coupon' => [
                'name' => '优惠券',
                'url' => 'pages/user/coupon/coupon',
                'icon' => 'coupon'
            ],
            'dealer' => [
                'name' => '分销中心',
                'url' => 'pages/dealer/index/index',
                'icon' => 'branch-one'
            ],
            'address' => [
                'name' => '收货地址',
                'url' => 'pages/address/index',
                'icon' => 'local'
            ],
//            'sharing_order' => [
//                'name' => '拼团订单',
//                'url' => 'pages/sharing/order/index',
//                'icon' => 'pintuan'
//            ],
//            'my_bargain' => [
//                'name' => '我的砍价',
//                'url' => 'pages/bargain/index/index?tab=1',
//                'icon' => 'kanjia'
//            ],
//            'help' => [
//                'name' => '我的帮助',
//                'url' => 'pages/user/help/index',
//                'icon' => 'help'
//            ],
        ];
        // 判断分销功能是否开启
        if (DealerSettingModel::isOpen()) {
            $menus['dealer']['name'] = DealerSettingModel::getDealerTitle();
        } else {
            unset($menus['dealer']);
        }
        return $menus;
    }

    public function heartBeatProcess($params)
    {
        log_write("this is heart beat to be implement");
    }

    public function alarmMessageProcess($params, $file)
    {
        $serial_no = $params['cameraId'];
        $saveKey = "/uploads/images/{$serial_no}/{year}{mon}{day}/{filename}{.suffix}";
        //默认普通上传文件
        try {
            // 设备信息
            $this->monitorDevice = CommunityMonitorDevice::detail(['serial_no'=>$serial_no]);
            if($this->monitorDevice == null) {
                log_write([
                    'message' => "the monitor device is not exist",
                    'params' => $params,
                ]);
                $this->error("监控设备不存在");
            }
            $upload = new Upload($file);
            $url = $upload->uploadWithoutAttachment($upload->getSavekey($saveKey));
            // 将数据保存至db
            $eventId = self::getMonitorAlarmCache($serial_no);
            if (!$eventId) {
                list($usec, $sec) = explode(" ", microtime());
                $params['id'] = md5(strval($sec) + strval($usec));
                self::setMonitorAlarmCache($serial_no, $params['id']);
            } else {
                $params['id'] = $eventId;
            }
            $monitorAlarmData = $this->getMonitorAlarmData($params, $url);
            log_write($monitorAlarmData);
            AlarmLog::add($monitorAlarmData);
            // 发送通知
            if (!$eventId) $this->sendSubsribeMessageData($monitorAlarmData);
        } catch (Exception $e) {
            log_write($e->getMessage());
            return $this->error($e->getMessage());
        }
        $this->success(__('Uploaded successful'));
    }

    private function getMonitorAlarmData($params, $url)
    {
        return [
            'id' => $params['id'],
            'serial_no' => $params['cameraId'],
            'monitor_labels' => $params['RFIDArray'],
            'alarm_image' => $url,
            'snaptime' => $params['snapTime'],
            'community_monitor_point_id' => $this->monitorDevice['community_monitor_point_id'],
            'community_id' => $this->monitorDevice['community_id'],
            'company_id' => $this->monitorDevice['company_id']
        ];
    }

    private function sendSubsribeMessageData($monitorAlarmData)
    {
        // 发送入梯监控通知
        $userIds = (new CommunityAuthorityModel)->getAuthUserList($this->monitorDevice['community_id']);
        log_write($userIds);
        if(!empty($userIds)) {
            $messageService = new MessageService($this->monitorDevice['company_id']);
            $notice = $this->getSubscribeMessageData($monitorAlarmData);
            $labelArr = explode(",", $monitorAlarmData['monitor_labels']);
            foreach ($labelArr as $item) {
                $monitorLabel = (new CommunityMonitorLabelModel)->getDetail(['label_no'=>$item]);
                if(!empty($monitorLabel)) {
                    $notice['label'] = $item;
                    if(empty($monitorLabel['room_no'])) {
                        $notice['content'] = "标签" . $item . "未绑定住户";
                    } else {
                        $notice['content'] = "住户：" . $monitorLabel['room_no'] . " " . $monitorLabel['resident_name'];
                    }
                    foreach ($userIds as $userId) {
                        if(!empty($userId)) $messageService->monitorAlarm($notice, UsersModel::get($userId));
                    }
                } else {
                    log_write([
                        'message' => "the label is not bind with user",
                        'alarm' => $monitorAlarmData,
                    ]);
                }
            }
        } else {
            log_write([
                'message' => "there is not authority wechat users",
                'alarm' => $monitorAlarmData,
            ]);
        }
    }

    private function getSubscribeMessageData($alarm)
    {
        $monitorPoint = CommunityMonitorPointModel::get($alarm['community_monitor_point_id']);
        return [
            'company_id' => $this->monitorDevice['company_id'],
            'id' => $alarm['id'],
            'type' => "电单车入梯监控告警",
            'area' => $monitorPoint['name'],
            'content' => $alarm['monitor_labels'],
            'monitor_labels' => $alarm['monitor_labels'],
            'snaptime' => $alarm['snaptime'],
        ];
    }

}
