<?php

namespace app\api\controller\user;

use app\common\controller\Api;
use app\api\model\UserCommunity as UserCommunityModel;

/**
 * 用户充值管理
 * Class Coupon
 * @package app\api\controller
 */
class Recharge extends Api
{
    /* @var UserCommunityModel $model */
    private $model;

    /* @var \app\api\model\User $model */
    private $user;

    /**
     * 构造方法
     * @throws \app\common\exception\BaseException
     * @throws \think\exception\DbException
     */
    public function _initialize()
    {
        parent::_initialize();
        $this->model = new UserCommunityModel;
        $this->user = $this->getUser();
    }

    /**
     * 用户充值列表
     * @param double $lng
     * @param double $lat
     * @return array
     * @throws \think\db\exception\DataNotFoundException
     * @throws \think\db\exception\ModelNotFoundException
     * @throws \think\exception\DbException
     */
    public function lists()
    {
        $list = $this->model->getList($this->user['id']);
        return $this->renderSuccess(compact('list'));
    }

    /**
     * 用户充值
     * @param $community_id
     * @return array
     * @throws \think\exception\DbException
     */
    public function associate($community_id)
    {
        if ($this->model->associate($this->user, $community_id)) {
            return $this->renderSuccess([], '添加成功');
        }
        return $this->error($this->model->getError() ?: '添加失败');
    }

    /**
     * 移除常用小区
     * @param $community_id
     * @return array
     * @throws \think\exception\DbException
     */
    public function unassociate($community_id)
    {
        if ($this->model->unassociate($this->user, $community_id)) {
            return $this->renderSuccess([], '移除成功');
        }
        return $this->error($this->model->getError() ?: '移除失败');
    }

}