<?php

namespace app\api\model;

use app\api\model\CommunityAuthority as CommunityAuthorityModel;
use app\api\model\CommunityMonitorLabel as CommunityMonitorLabelModel;
use app\api\model\CommunityMonitorPoint as CommunityMonitorPointModel;
use app\api\model\Users as UsersModel;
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
        'serial_no',
        'community_monitor_point_id',
        'community_id',
        'community_monitor_label_ids',
        'deletetime',
        'createtime',
        'updatetime'
    ];

    /**
     * 告警事件列表
     * @param $page
     * @param $limit
     * @return array|bool|\PDOStatement|string|\think\Collection
     * @throws \think\db\exception\DataNotFoundException
     * @throws \think\db\exception\ModelNotFoundException
     * @throws \think\exception\DbException
     * @throws Exception
     */
    public function getList($page, $limit)
    {
        // 获取数量
        $this->page($page);
        $this->limit($limit);
        // 获取门店列表数据
        $data = $this->group('event_id')
            ->order(['createtime' => 'desc'])
            ->select();
        $community = new Community();
        $label = new CommunityMonitorLabel();
        foreach ($data as $key=>$item) {
            // community
            $data[$key]['community'] = $community->getDetail($item['community_id']);
            // resident
            $labelArr = explode(",", $item['monitor_labels']);
            $temp = [];
            foreach ($labelArr as $label_no) {
                $temp[$label_no] = $label->getDetail(['label_no'=>$label_no]);
            }
            $data[$key]['resident'] = $temp;
        }
        return $data;
    }

    /**
     * 获取监控数据列表
     * @param $eventId
     * @return bool|\PDOStatement|string|\think\Collection
     * @throws \think\db\exception\DataNotFoundException
     * @throws \think\db\exception\ModelNotFoundException
     * @throws \think\exception\DbException
     */
    public function getDetail($eventId)
    {
        // 获取监控列表数据
        $list = $this->where('event_id', 'eq', $eventId)
            ->order(['createtime' => 'asc'])
            ->select();
        if(count($list) > 1) {
            return implode(",", array_column($list, 'alarm_image'));
        } else {
            return $list[0]['alarm_image'];
        }
//        if(count($list) > 1) {
//            $list[0]['alarm_images'] = implode(",", array_column($list, 'alarm_image'));
//        } else {
//            $list[0]['alarm_images'] = $list[0]['alarm_image'];
//        }
//        $data = $list[0];
//        unset($data['alarm_image']);
//        $data['community'] = (new Community())->getDetail($data['community_id']);
//        $labelArr = explode(",", $data['monitor_labels']);
//        $temp = [];
//        foreach ($labelArr as $item) {
//            $temp[$item] = (new CommunityMonitorLabel())->getDetail(['label_no'=>$item]);
//        }
//        $data['resident'] = $temp;
//        return $data;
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
                $this->error = "监控设备不存在";
            }
            $upload = new Upload($file);
            $url = $upload->uploadWithoutAttachment($upload->getSavekey($saveKey));
            // 将数据保存至db
            list($usec, $sec) = explode(" ", microtime());
            $params['id'] = md5(strval($sec) + strval($usec));
            $eventId = self::getMonitorAlarmCache($serial_no);
            if (!$eventId) {
                $params['event_id'] = $params['id'];
                self::setMonitorAlarmCache($serial_no, $params['event_id']);
            } else {
                $params['event_id'] = $eventId;
            }
            $monitorAlarmData = $this->getMonitorAlarmData($params, $url);
            log_write($monitorAlarmData);
            self::add($monitorAlarmData);
            // 发送通知
            if (!$eventId) $this->sendSubsribeMessageData($monitorAlarmData);
        } catch (Exception $e) {
            log_write($e->getMessage());
            $this->error = $e->getMessage();
            return false;
        }
        return true;
    }

    private function getMonitorAlarmData($params, $url)
    {

        return [
            'id' => $params['id'],
            'event_id' => $params['event_id'],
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
