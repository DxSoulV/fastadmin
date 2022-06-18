<?php

namespace app\api\controller;

use app\api\model\CommunityMonitorDevice;
use app\api\model\CommunityAuthority as CommunityAuthorityModel;
use app\api\model\CommunityMonitorLabel as CommunityMonitorLabelModel;
use app\api\model\CommunityMonitorPoint as CommunityMonitorPointModel;
use app\api\model\Users as UsersModel;
use app\api\model\monitor\AlarmLog;
use app\common\controller\Api;
use app\common\library\Upload;
use app\common\service\Message as MessageService;
use think\Exception;

/**
 * 优惠券中心
 * Class Monitor
 * @package app\api\controller
 */
class Monitor extends Api
{

    private $monitorDevice;

    /**
     * 告警
     * @param string $lng
     * @param string $lat
     * @return array
     * @throws \think\exception\DbException
     */
    public function alarm()
    {
        $params = $this->request->param();
        log_write($params);
        if(key_exists('terminal', $params)) {
            return $this->heartBeatProcess($params);
        } else {
            $file = $this->request->file('file');
            return $this->alarmMessageProcess($params, $file);
        }
    }

    private function heartBeatProcess($params)
    {
        log_write("this is heart beat to be implement");
    }

    private function alarmMessageProcess($params, $file)
    {
        $serial_no = $params['cameraId'];
        $saveKey = "/uploads/images/{$serial_no}/{year}{mon}{day}/{filename}{.suffix}";
        //默认普通上传文件
        try {
            $upload = new Upload($file);
            $url = $upload->uploadWithoutAttachment($upload->getSavekey($saveKey));
            // 将数据保存至db
            $monitorAlarmData = $this->getMonitorAlarmData($params, $url);
            log_write($monitorAlarmData);
            AlarmLog::add($monitorAlarmData);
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
                            $notice['content'] = $monitorLabel['room_no'] . "住户" . $monitorLabel['resident_name'] . "被检测到";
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
        } catch (Exception $e) {
            log_write($e->getMessage());
            return $this->error($e->getMessage());
        }
        $this->success(__('Uploaded successful'));
    }

    private function getMonitorAlarmData($params, $url)
    {
        list($usec, $sec) = explode(" ", microtime());
        // 设备信息
        $this->monitorDevice = CommunityMonitorDevice::detail(['serial_no'=>$params['cameraId']]);
        return [
            'id' => md5(strval($sec) + strval($usec)),
            'serial_no' => $params['cameraId'],
            'monitor_labels' => $params['RFIDArray'],
            'alarm_image' => $url,
            'snaptime' => $params['snapTime'],
            'community_monitor_point_id' => $this->monitorDevice['community_monitor_point_id'],
            'community_id' => $this->monitorDevice['community_id'],
            'company_id' => $this->monitorDevice['company_id']
        ];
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