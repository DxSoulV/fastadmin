<?php

namespace app\api\controller;

use app\api\model\CommunityMonitorDevice;
use app\api\model\CommunityAuthority as CommunityAuthorityModel;
use app\api\model\CommunityMonitorLabel as CommunityMonitorLabelModel;
use app\api\model\Monitor as MonitorModel;
use app\api\model\Users as UsersModel;
use app\api\model\monitor\AlarmLog;
use app\common\controller\Api;
use app\common\exception\BaseException;
use app\common\library\RedisKey;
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
     * @var \app\api\model\Monitor
     */
    private $model;

    /**
     * 构造方法
     * @throws \app\common\exception\BaseException
     * @throws \think\exception\DbException
     */
    public function _initialize()
    {
        parent::_initialize();
        $this->model = new MonitorModel;
    }
    /**
     * 告警
     * @return array
     * @throws \think\exception\DbException
     */
    public function alarm()
    {
        $params = $this->request->param();
        log_write($params);
        if(key_exists('terminal', $params)) {
            return $this->model->heartBeatProcess($params);
        } else {
            $file = $this->request->file('file');
            return $this->model->alarmMessageProcess($params, $file);
        }
    }





}