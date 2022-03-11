<?php

namespace app\api\controller;

use app\api\model\Community as CommunityModel;
use app\common\controller\Api;

/**
 * 优惠券中心
 * Class Coupon
 * @package app\api\controller
 */
class Community extends Api
{
    /**
     * 优惠券列表
     * @return array
     * @throws \app\common\exception\BaseException
     * @throws \think\db\exception\DataNotFoundException
     * @throws \think\db\exception\ModelNotFoundException
     * @throws \think\exception\DbException
     */

    /**
     * 小区列表
     * @param string $lng
     * @param string $lat
     * @return array
     * @throws \think\exception\DbException
     */
    public function lists($lng = '', $lat = '')
    {
        $model = new CommunityModel;
        $list = $model->getList(true, $lng, $lat);
        return $this->renderSuccess(compact('list'));
    }

    /**
     * 小区详情
     * @param $community_id
     * @return array
     * @throws \think\exception\DbException
     */
    public function detail($community_id)
    {
        $detail = CommunityModel::detail($community_id);
        return $this->renderSuccess(compact('detail'));
    }

}