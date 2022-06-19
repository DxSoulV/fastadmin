<?php

namespace app\common\service;

use app\common\model\Users as UserModel;
use app\common\model\Wxapp as WxappModel;
use app\common\enum\WithdrawType as WithdrawTypeEnum;
use app\common\library\wechat\WxPay;

/**
 * 微信付款至零钱服务类
 * Class Transfer
 * @package app\common\service
 */
class Transfer
{
    /**
     * 执行提现付款
     * @param \app\common\model\BaseModel $withdraw 提现信息
     * @return bool
     * @throws \think\Exception
     * @throws \think\exception\DbException
     * @throws \app\common\exception\BaseException
     */
    public function execute(&$withdraw)
    {
        $user = UserModel::get($withdraw['users_id']);
        // 1.微信支付退款
        if ($withdraw['pay_type'] == WithdrawTypeEnum::WECHAT) {
            return $this->wxpay($withdraw, $user);
        }
        return false;
    }

    /**
     * 微信支付付款
     * @param $withdraw
     * @param double $user
     * @return bool
     * @throws \app\common\exception\BaseException
     * @throws \think\exception\DbException
     */
    private function wxpay(&$withdraw, $user)
    {
        $wxappId = WxappModel::getMappingWxappId(['company_id'=>$withdraw['company_id']]);
        $wxConfig = WxappModel::getWxappCache($wxappId);
        $WxPay = new WxPay($wxConfig);
        return $WxPay->transfers($withdraw, $user['open_id'], "提现");
    }

}