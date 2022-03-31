<?php

namespace app\common\service\dealer\community\charge;

use app\admin\model\Admin;
use app\api\model\CommunityDealerSetting;
use app\common\enum\balanceLog\Scene as SceneEnum;
use app\common\enum\community\charge\OrderStatus;
use app\common\enum\PartnerType;
use app\common\library\helper;
use app\common\model\user\BalanceLog as UserBalanceLogModel;
use app\common\model\admin\BalanceLog as AdminBalanceLogModel;
use app\common\model\Users;

/**
 * 分销商订单模型
 * Class Apply
 * @package app\common\service\dealer\community\charge
 */
class Order
{
    const THIRD_PAY_RATE = 0.994;

    /**
     * 发放订单佣金
     * @param array|\think\Model $order 订单详情
     * @return bool|false|int
     * @throws \think\Exception
     * @throws \think\exception\DbException
     */
    public function grantMoney($order)
    {
        // 订单是否已完成
        if ($order['step'] != OrderStatus::ORDER_SETTLED) {
            return false;
        }
        // 重新计算分销佣金
        $capital = (new self)->getCapitalByOrder($order);
        // 发放佣金 - 用户分润绑定的C端账号
        if(!empty($capital['user'])) {
            (new Users)->onBatchIncBalance($capital['user']['balance']);
            // 记录balance日志
            (new UserBalanceLogModel)->onBatchAdd($capital['user']['balanceLog']);
        }
        // 发放佣金 - 用户分润绑定的B端账号
        if(!empty($capital['admin'])) {
            (new Admin)->onBatchIncBalance($capital['admin']['balance']);
            // 记录balance日志
            (new AdminBalanceLogModel)->onBatchAdd($capital['admin']['balanceLog']);
        }
    }

    /**
     * 计算订单分销佣金
     * @param $order
     * @return array
     */
    protected function getCapitalByOrder($order)
    {
        // 分销订单佣金数据
        $capital = [
            // 用户C端分润账号
            'user' => [],
            // 用户C端分润账号
            'admin' => [],
        ];
        // 获取订单分润设置
        $setting = CommunityDealerSetting::detail($order['community_id']);
        if(empty($setting) || $setting['partner_num']==0) {
            return $capital;
        }
        // 分销订单佣金数据
        if($setting['partner_num'] >= 1) {
            $amount = helper::bcmul($order['settle_power_num'] * 0.1 * $setting['first_partner_percent'] / 100, self::THIRD_PAY_RATE);
            // 分润后台账号
            if($setting['first_partner_type'] == PartnerType::ADMIN) {
                $capital['admin']['balance'][$setting['first_partner_admin_id']] = $amount;
                $capital['admin']['balanceLog'][] = [
                    'admin_id' => $setting['first_partner_admin_id'],
                    'scene' => SceneEnum::PROFIT,
                    'money' => $amount,
                    'describe' => vsprintf(SceneEnum::data()[SceneEnum::PROFIT]['describe'], $order['order_no']),
                    'company_id' => $setting['company_id']
                ];
            } else if($setting['first_partner_type'] == PartnerType::USER) {
                $capital['user']['balance'][$setting['first_partner_users_id']] = $amount;
                $capital['user']['balanceLog'][] = [
                    'users_id' => $setting['first_partner_users_id'],
                    'scene' => SceneEnum::PROFIT,
                    'money' => $amount,
                    'describe' => vsprintf(SceneEnum::data()[SceneEnum::PROFIT]['describe'], $order['order_no']),
                    'company_id' => $setting['company_id']
                ];
            }
        };
        if($setting['partner_num'] >= 2) {
            $amount = helper::bcmul($order['settle_power_num'] * 0.1 * $setting['second_partner_percent'] / 100, self::THIRD_PAY_RATE);
            // 分润后台账号
            if($setting['second_partner_type'] == PartnerType::ADMIN) {
                $capital['admin']['balance'][$setting['second_partner_admin_id']] = $amount;
                $capital['admin']['balanceLog'][] = [
                    'admin_id' => $setting['second_partner_admin_id'],
                    'scene' => SceneEnum::PROFIT,
                    'money' => $amount,
                    'describe' => vsprintf(SceneEnum::data()[SceneEnum::PROFIT]['describe'], $order['order_no']),
                    'company_id' => $setting['company_id']
                ];
            } else if($setting['second_partner_type'] == PartnerType::USER) {
                $capital['user']['balance'][$setting['second_partner_users_id']] = $amount;
                $capital['user']['balanceLog'][] = [
                    'users_id' => $setting['second_partner_users_id'],
                    'scene' => SceneEnum::PROFIT,
                    'money' => $amount,
                    'describe' => vsprintf(SceneEnum::data()[SceneEnum::PROFIT]['describe'], $order['order_no']),
                    'company_id' => $setting['company_id']
                ];
            }
        };
        if($setting['partner_num'] >= 3) {
            $amount = helper::bcmul($order['settle_power_num'] * 0.1 * $setting['third_partner_percent'] / 100, self::THIRD_PAY_RATE);
            // 分润后台账号
            if($setting['third_partner_type'] == PartnerType::ADMIN) {
                $capital['admin']['balance'][$setting['third_partner_admin_id']] = $amount;
                $capital['admin']['balanceLog'][] = [
                    'admin_id' => $setting['third_partner_admin_id'],
                    'scene' => SceneEnum::PROFIT,
                    'money' => $amount,
                    'describe' => vsprintf(SceneEnum::data()[SceneEnum::PROFIT]['describe'], $order['order_no']),
                    'company_id' => $setting['company_id']
                ];
            } else if($setting['third_partner_type'] == PartnerType::USER) {
                $capital['user']['balance'][$setting['third_partner_users_id']] = $amount;
                $capital['user']['balanceLog'][] = [
                    'users_id' => $setting['third_partner_users_id'],
                    'scene' => SceneEnum::PROFIT,
                    'money' => $amount,
                    'describe' => vsprintf(SceneEnum::data()[SceneEnum::PROFIT]['describe'], $order['order_no']),
                    'company_id' => $setting['company_id']
                ];
            }
        };
        if($setting['partner_num'] >= 4) {
            $amount = helper::bcmul($order['settle_power_num'] * 0.1 * $setting['fourth_partner_percent'] / 100, self::THIRD_PAY_RATE);
            // 分润后台账号
            if($setting['fourth_partner_type'] == PartnerType::ADMIN) {
                $capital['admin']['balance'][$setting['fourth_partner_admin_id']] = $amount;
                $capital['admin']['balanceLog'][] = [
                    'admin_id' => $setting['fourth_partner_admin_id'],
                    'scene' => SceneEnum::PROFIT,
                    'money' => $amount,
                    'describe' => vsprintf(SceneEnum::data()[SceneEnum::PROFIT]['describe'], $order['order_no']),
                    'company_id' => $setting['company_id']
                ];
            } else if($setting['fourth_partner_type'] == PartnerType::USER) {
                $capital['user']['balance'][$setting['fourth_partner_users_id']] = $amount;
                $capital['user']['balanceLog'][] = [
                    'users_id' => $setting['fourth_partner_users_id'],
                    'scene' => SceneEnum::PROFIT,
                    'money' => $amount,
                    'describe' => vsprintf(SceneEnum::data()[SceneEnum::PROFIT]['describe'], $order['order_no']),
                    'company_id' => $setting['company_id']
                ];
            }
        };
        if($setting['partner_num'] >= 5) {
            $amount = helper::bcmul($order['settle_power_num'] * 0.1 * $setting['fifth_partner_percent'] / 100, self::THIRD_PAY_RATE);
            // 分润后台账号
            if($setting['fifth_partner_type'] == PartnerType::ADMIN) {
                $capital['admin']['balance'][$setting['fifth_partner_admin_id']] = $amount;
                $capital['admin']['balanceLog'][] = [
                    'admin_id' => $setting['fifth_partner_admin_id'],
                    'scene' => SceneEnum::PROFIT,
                    'money' => $amount,
                    'describe' => vsprintf(SceneEnum::data()[SceneEnum::PROFIT]['describe'], $order['order_no']),
                    'company_id' => $setting['company_id']
                ];
            } else if($setting['fifth_partner_type'] == PartnerType::USER) {
                $capital['user']['balance'][$setting['fifth_partner_users_id']] = $amount;
                $capital['user']['balanceLog'][] = [
                    'users_id' => $setting['fifth_partner_users_id'],
                    'scene' => SceneEnum::PROFIT,
                    'money' => $amount,
                    'describe' => vsprintf(SceneEnum::data()[SceneEnum::PROFIT]['describe'], $order['order_no']),
                    'company_id' => $setting['company_id']
                ];
            }
        };
        return $capital;
    }

}
