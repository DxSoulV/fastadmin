<?php

namespace app\api\controller;

use app\api\model\Community as CommunityModel;
use app\common\controller\Api;
use app\common\exception\UploadException;
use app\common\library\Upload;

/**
 * 优惠券中心
 * Class Monitor
 * @package app\api\controller
 */
class Monitor extends Api
{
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
            $this->heartBeatProcess($params);
        } else {
            $deviceId = $params['cameraId'];
            $saveKey = "/uploads/images/{$deviceId}/{year}{mon}{day}/{filename}{.suffix}";
            //默认普通上传文件
            $url = "";
            $file = $this->request->file('file');
            try {
                $upload = new Upload($file);
                $url = $upload->uploadWithoutAttachment($upload->getSavekey($saveKey));
            } catch (UploadException $e) {
                $this->error($e->getMessage());
            }
            $this->success(__('Uploaded successful'), ['url' => $url]);
        }
        return $this->renderSuccess();
    }

    private function heartBeatProcess($params)
    {
        log_write("this is heart beat to be implement");
    }

    private function alarmMessageProcess($params)
    {
        log_write("this is heart beat to be implement");
    }

}