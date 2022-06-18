<?php

namespace app\api\controller;

use app\api\model\Community as CommunityModel;
use app\common\controller\Api;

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
        log_write($this->request->param());
        return $this->renderSuccess();
    }

}