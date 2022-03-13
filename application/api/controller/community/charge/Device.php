<?php

namespace app\api\controller\community\charge;

use app\common\controller\Api;

/**
 * 小区-设备管理
 * Class Goods
 * @package app\api\controller\sharp
 */
class Device extends Api
{
    /**
     * 小区设备扫码
     * @return void
     */
    public function scan()
    {
        var_dump($_SERVER['REQUEST_URI']);
        var_dump($_SERVER['DOCUMENT_ROOT']);
        echo "ec7fc04ea2f8c9fbd97feb9c1047b1cd";
    }

    /**
     * 获取设备详情
     * @param $active_time_id
     * @param $sharp_goods_id
     * @return array
     * @throws \think\exception\DbException
     */
    public function detail($active_time_id, $sharp_goods_id)
    {
        // 获取秒杀活动商品详情
        $service = new ActiveService;
        $data = $service->getyActiveGoodsDetail($active_time_id, $sharp_goods_id);
        if ($data === false) {
            return $this->renderError($service->getError());
        }
        return $this->renderSuccess($data);
    }

}