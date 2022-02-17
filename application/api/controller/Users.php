<?php

namespace app\api\controller;

use app\api\model\Users as UserModel;
use app\common\controller\Api;

/**
 * 用户管理
 * Class Users
 * @package app\api
 */
class Users extends Api
{
    protected $noNeedLogin = ['login'];
    protected $noNeedRight = '*';

    /**
     * 用户自动登录
     * @return array
     * @throws \app\common\exception\BaseException
     * @throws \think\Exception
     * @throws \think\exception\DbException
     */
    public function login()
    {
        $model = new UserModel;
        return $this->renderSuccess([
            'user_id' => $model->login($this->request->post()),
            'token' => $model->getToken()
        ]);
    }

    /**
     * 用户cloud云登录
     * @return array
     * @throws \app\common\exception\BaseException
     * @throws \think\Exception
     * @throws \think\exception\DbException
     */
    public function wxcloudlogin()
    {
        $model = new UserModel;
        return $this->renderSuccess([
            'user_id' => $model->wxcloudlogin($this->request->post()),
            'token' => $model->getToken()
        ]);
    }

    /**
     * h5登录用于测试
     * @return array
     * @throws \app\common\exception\BaseException
     * @throws \think\Exception
     * @throws \think\exception\DbException
     */
    public function login2h5()
    {
        $model = new UserModel;
        return $this->renderSuccess([
            'user_id' => $model->login2h5($this->request->post()),
            'token' => $model->getToken()
        ]);
    }
    /**
     * 当前用户详情
     * @return array
     * @throws \app\common\exception\BaseException
     * @throws \think\exception\DbException
     */
    public function detail()
    {
        // 当前用户信息
        $userInfo = $this->getUser();
        return $this->renderSuccess(compact('userInfo'));
    }

}
