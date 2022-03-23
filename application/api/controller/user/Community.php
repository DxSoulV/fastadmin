<?php

namespace app\api\controller\user;

use app\common\controller\Api;
use app\api\model\UserCommunity as UserCommunityModel;
use app\common\exception\BaseException;
use think\Exception;

/**
 * 用户常用小区
 * Class Coupon
 * @package app\api\controller
 */
class Community extends Api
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
     * 常用小区列表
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
     * 最近常用小区
     * @param $lng
     * @param $lat
     * @return array
     * @throws \think\exception\DbException
     */
    public function nearest($lng = 0, $lat = 0)
    {
        if($lng==0 || $lat==0) {
            $this->error("定位位置信息错误");
        }
        $data = $this->model->nearest($this->user['id'], $lng, $lat);
        return $this->renderSuccess($data);
    }

    /**
     * 添加常用小区
     * @param $community_id
     * @return array
     * @throws \think\exception\DbException
     */
    public function associate($community_id)
    {
        if ($this->model->associate($this->user, $community_id)) {
            $list = $this->model->getList($this->user['id']);
            return $this->renderSuccess(compact('list'), '添加成功');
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
        $result = $this->model->unassociate($this->user, $community_id);
        if ($result) {
            $list = $this->model->getList($this->user['id']);
            return $this->renderSuccess(compact('list'), '移除成功');
        } else if ($result === 0) {
            return $this->error('常用小区不存在');
        }
        return $this->error($this->model->getError() ?: '移除失败');
    }

}