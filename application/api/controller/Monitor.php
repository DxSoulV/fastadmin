<?php

namespace app\api\controller;

use app\api\model\CommunityMonitorDevice;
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
//            return $this->alarmMessageProcess($params, $file);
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
        $url = "";
        try {
            $upload = new Upload($file);
            $url = $upload->uploadWithoutAttachment($upload->getSavekey($saveKey));
            // 将数据保存至db
            $monitorAlarmData = $this->getMonitorAlarmData($params, $url);
            AlarmLog::add($monitorAlarmData);
            // 发送入梯监控通知
            $messageService = new MessageService($this->monitorDevice['company_id']);
            $messageService->monitorAlarm($this->getSubscribeMessageData($params, $monitorAlarmData['id']));
        } catch (Exception $e) {
            log_write($e->getMessage());
            return $this->error($e->getMessage());
        }
        $this->success(__('Uploaded successful'), ['url' => $url]);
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

    private function getSubscribeMessageData($params, $alarmId)
    {
        list($usec, $sec) = explode(" ", microtime());
        // 设备信息
        $this->monitorDevice = CommunityMonitorDevice::detail(['serial_no'=>$params['cameraId']]);
        return [
            'id' => md5(strval($sec) + strval($usec)),
            'serial_no' => $params['cameraId'],
            'monitor_labels' => $params['RFIDArray'],
            'alarm_image' => $alarmId,
            'snaptime' => $params['snapTime'],
            'community_monitor_point_id' => $this->monitorDevice['community_monitor_point_id'],
            'community_id' => $this->monitorDevice['community_id'],
            'company_id' => $this->monitorDevice['company_id']
        ];
    }

}