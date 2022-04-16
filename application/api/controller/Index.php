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
        echo file_get_contents("https://dev.saas.air-plus.cn/qrcode/build?text=http%3A%2F%2Fwww.example.com&label=%E7%A4%BA%E4%BE%8B%E6%96%87%E5%AD%97&logo=0&labelalignment=center&foreground=%23000000&background=%23ffffff&size=300&padding=10&logosize=50&labelfontsize=14&errorcorrection=medium", false, stream_context_create([
            "ssl" => [
                "verify_peer" => false,
                "verify_peer_name" => false
            ]
        ]));
    }

    public function socktest()
    {
        $address_array = ["tcp://127.0.0.1:9898"];
        $sockClient = SocketClient::instance("socktest");
        $sockClient->config($address_array);
        $params = $this->request->param();
        if(empty($params)) {
            $params['command'] = "charge.start";
            $params['serial_no'] = "3b37ab04";
            $params['message_id'] = 96;
            $params['order_no'] = "20220324102100562022032410210056";
            $params['port_num'] = 2;
            $params['charge_times'] = 2;
        }
        try {
            $return = $sockClient->boxcall($params);
            if($return['code']==1) {
                $this->success($return['msg'], $return['data']);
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
