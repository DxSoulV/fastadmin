<?php

namespace app\api\controller\community\task;

use app\common\controller\Api;
use app\api\model\CommunityTask as CommunityTaskModel;

/**
 * 小区-施工任务管理
 * Class Task
 * @package app\api\controller\community\task
 */
class Task extends Api
{
    /* @var \app\api\model\Users $user */
    private $user;

    /**
     * 构造方法
     * @throws \app\common\exception\BaseException
     * @throws \think\exception\DbException
     */
    public function _initialize()
    {
        parent::_initialize();
        // 用户信息
        $this->user = $this->getUser();
    }

    /**
     * 施工任务列表
     * @return array
     */
    public function lists()
    {
        $list = (new CommunityTaskModel)->getList($this->user['id']);
        return $this->renderSuccess(compact('list'));
    }

}