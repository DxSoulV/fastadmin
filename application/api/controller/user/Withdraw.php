<?php

namespace app\api\controller\user;

use app\api\model\user\Withdraw as WithdrawModel;
use app\common\controller\Api;
use app\common\exception\BaseException;
use app\common\service\Order as OrderService;
use think\Exception;
use think\exception\DbException;
use think\exception\PDOException;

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
        $formData = json_decode(htmlspecialchars_decode($data), true);
        $formData['order_no'] = OrderService::createOrderNo();
        $model = new WithdrawModel;
        if ($model->submit($this->user, $formData)) {
            $withdraw = WithdrawModel::get(['order_no' => $formData['order_no']]);
            try {
                if($withdraw->wechatPay($this->user)) {
                    return $this->renderSuccess(null, '申请提现成功');
                }
            } catch (Exception $e) {
                $withdraw->save([
                    'reject_reason' => "提现发生异常：" . $e->getMessage()
                ]);
                return $this->error("提现发生异常：" . $e->getMessage());
            }
            return $this->error($withdraw->getError() ?: '提现失败');
        }
        return $this->error($model->getError() ?: '申请提现失败');
    }

    /**
     * 提现明细
     * @param int $status
     * @return array
     * @throws \think\exception\DbException
     */
    public function lists($status = -1)
    {
        $model = new WithdrawModel;
        return $this->renderSuccess([
            // 提现明细列表
            'list' => $model->getList($this->user['id'], intval($status)),
        ]);
    }

}