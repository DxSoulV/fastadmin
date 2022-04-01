<?php

namespace app\api\controller\user;

use app\api\model\user\Withdraw as WithdrawModel;
use app\common\controller\Api;

/**
 * 用户提现
 * Class Withdraw
 * @package app\api\controller\user
 */
class Withdraw extends Api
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
     * 提交提现申请
     * @param $data
     * @return array
     * @throws \app\common\exception\BaseException
     */
    public function submit($data)
    {
        var_dump($data);
        $formData = json_decode(htmlspecialchars_decode($data), true);
        var_dump($formData);
        $model = new WithdrawModel;
        if ($model->submit($this->user, $formData)) {
            return $this->renderSuccess([], '申请提现成功');
        }
        return $this->error($model->getError() ?: '提交失败');
    }

    /**
     * 分销商提现明细
     * @param int $status
     * @return array
     * @throws \think\exception\DbException
     */
    public function lists($status = -1)
    {
        $model = new WithdrawModel;
        return $this->renderSuccess([
            // 提现明细列表
            'list' => $model->getList($this->user['user_id'], (int)$status),
            // 页面文字
            'words' => $this->setting['words']['values'],
        ]);
    }

}