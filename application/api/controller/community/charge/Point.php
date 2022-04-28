<?php

namespace app\api\controller\community\charge;

use app\api\model\CommunityTask;
use app\common\controller\Api;
use app\api\model\CommunityChargePoint as CommunityChargePointModel;
use app\api\model\CommunityTask as CommunityTaskModel;

/**
 * 小区-充电点管理
 * Class Goods
 * @package app\api\controller\sharp
 */
class Point extends Api
{
    /* @var CommunityChargePointModel $model */
    private $model;

    /* @var \app\api\model\Users $model */
    private $user;

    /**
     * 构造方法
     * @throws \app\common\exception\BaseException
     * @throws \think\exception\DbException
     */
    public function _initialize()
    {
        parent::_initialize();
        $this->model = new CommunityChargePointModel;
        $this->user = $this->getUser();
    }

    /**
     * @param $task_id
     * @param $point_name
     * @param $point_address
     * @param $lng
     * @param $lat
     * @return void
     * @throws \think\exception\DbException
     */
    public function add($task_id, $point_name, $point_address, $lng, $lat)
    {
        $task = (new CommunityTaskModel)->getDetail($task_id);
        $result = $this->model->add($this->user, $task, [
            'name' => $point_name,
            'address' => $point_address,
            'lng' => $lng,
            'lat' => $lat,
            'community_id' => $task['community_id'],
            'company_id' => $task['company_id']
        ]);
        if ($result) {
            return $this->renderSuccess();
        }
        return $this->error($this->model->getError());
    }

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