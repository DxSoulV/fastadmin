<?php

namespace app\api\controller;

use app\common\controller\Api;
use app\common\library\SocketClient;
use think\cache\driver\Redis;
use think\Exception;

/**
 * 首页接口
 */
class Index extends Api
{
    protected $noNeedLogin = ['*'];
    protected $noNeedRight = ['*'];

    /**
     * 首页
     *
     */
    public function index()
    {
        echo "ec7fc04ea2f8c9fbd97feb9c1047b1cd";
    }

    public function socktest()
    {
        $address_array = ["tcp://127.0.0.1:8288"];
        $sockClient = SocketClient::instance("socktest");
        SocketClient::config($address_array);
        $params = $this->request->param();
        if(empty($params)) {
            $params['command'] = "startpower";
            $params['serialNo'] = "0002123123132131";
        }
        try {
            $return = $sockClient->boxcall($params);
            if($return['code']==1) {
                $this->success($return['msg']);
            } else {
                $this->error($return['msg']);
            }
        } catch (Exception $e) {
            $this->error($e->getMessage());
        }
    }

    public function redistest()
    {
        $redis = new Redis();
        $result = $redis -> set("adminsaas_test", "success");
        var_dump($result);
        $result = $redis -> get("adminsaas_test");
        var_dump($result);
    }
}
