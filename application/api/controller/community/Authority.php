<?php

namespace app\api\controller\community;

use app\api\model\CommunityAuthority as CommunityAuthorityModel;
use app\common\controller\Api;

/**
 * 小区授权
 * Class Authority
 * @package app\api\controller
 */
class Authority extends Api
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
        $model = new CommunityAuthorityModel;
        $list = $model->getList($lng, $lat);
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