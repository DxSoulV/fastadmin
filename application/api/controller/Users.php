<?php

namespace app\api\controller;

use app\api\model\Users as UserModel;
use app\api\service\Common;
use app\common\controller\Api;
use app\common\enum\community\charge\OrderStatus;
use app\common\enum\OrderType as OrderTypeEnum;
use app\common\service\charge\Complete as OrderCompleteService;
use think\Exception;

/**
 * 用户管理
 * Class Users
 * @package app\api
 */
class Users extends Api
{
    protected $noNeedRight = '*';

    /**
     * 用户自动登录
     * @return array
     * @throws \think\Exception
     */
    public function login()
    {
        $model = new UserModel;
        try {
            return $this->renderSuccess([
                'user_id' => $model->login($this->request->param()),
                'token' => $model->getToken()
            ]);
        } catch (Exception $e) {
            return $this->error($e->getMessage());
        }
    }

    /**
     * h5登录用于测试
     * @return array
     * @throws \think\Exception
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
        try {
            $userInfo = $this->getUser();
        } catch (BaseException $e) {
            return $this->error($e->getMessage());
        }
        return $this->renderSuccess(compact('userInfo'));
    }

    /**
     * 更新用户信息
     * @return array
     * @throws \app\common\exception\BaseException
     * @throws \think\exception\DbException
     */
    public function userinfo()
    {
        $model = new UserModel;
        // 当前用户信息
        try {
            $userInfo = $model->userinfo($this->request->param());
        } catch (BaseException $e) {
            return $this->error($e->getMessage());
        }
        return $this->renderSuccess(compact('userInfo'));
    }

    public function batchupdate()
    {
        $user = new UserModel;
        $data = [
            10005 => 0.2,
            10003 => 0.3
        ];
        var_dump($user->where(['id' => 10001])->query());
        foreach ($data as $userId => $balance) {
            $status = $user->where(['id' => $userId])->setInc('balance', $balance);
            var_dump($status);
        };
    }

}
