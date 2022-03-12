<?php

namespace app\api\controller\community\charge;

use app\common\controller\Api;
use app\api\model\CommunityChargePoint as CommunityChargePointModel;

/**
 * 小区-充电点管理
 * Class Goods
 * @package app\api\controller\sharp
 */
class Point extends Api
{
    /**
     * 小区充电点列表
     * @param $community_id
     * @return array
     */
    public function lists($community_id)
    {
        $list = (new CommunityChargePointModel)->getList($community_id);
        return $this->renderSuccess(compact('list'));
    }

    /**
     * 获取活动商品详情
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