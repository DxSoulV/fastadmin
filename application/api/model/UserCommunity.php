<?php

namespace app\api\model;

use app\common\library\helper;
use app\common\model\UserCommunity as UserCommunityModel;

/**
 * 用户优惠券模型
 * Class UserCommunity
 * @package app\api\model
 */
class UserCommunity extends UserCommunityModel
{
    /**
     * @param $user_id
     * @return bool|\PDOStatement|string|\think\Collection
     * @throws \think\db\exception\DataNotFoundException
     * @throws \think\db\exception\ModelNotFoundException
     * @throws \think\exception\DbException
     */
    public function getList($user_id)
    {
        return $this->where('users_id', '=', $user_id)
            ->select();
    }

    /**
     * 获取常用小区总数量
     * @param $user_id
     * @return int|string
     * @throws \think\Exception
     */
    public function getCount($user_id)
    {
        return $this->where('user_id', '=', $user_id)
            ->count();
    }

    /**
     * 获取最近的常用小区
     * @param $user_id
     * @return int|string
     * @throws \think\Exception
     */
    public function getNearest($user_id, $longitude, $latitude)
    {
        $list = self::getList($user_id);
        if(!empty($list)) {
            $sortList = Distance::sortByDistance($list, $longitude, $latitude);
            $nearest = $sortList[0];
            $nearest['point_list'] = [];
            return [$nearest];
        }
        return $list;
    }

    /**
     * 添加常用小区
     * @param $user
     * @param $community_id
     * @return bool|false|int
     * @throws \think\exception\DbException
     */
    public function receive($user, $community_id)
    {
        // 获取优惠券信息
        $community = Community::detail($community_id);
        // 验证优惠券是否可领取
        if (!$this->checkReceive($user, $community)) {
            return false;
        }
        // 添加领取记录
        return $this->add($user, $community);
    }

    /**
     * 添加常用小区
     * @param $user
     * @param Coupon $community
     * @return bool
     */
    private function add($user, $community)
    {
        // 计算有效期
        if ($community['expire_type'] == 10) {
            $start_time = time();
            $end_time = $start_time + ($community['expire_day'] * 86400);
        } else {
            $start_time = $community['start_time']['value'];
            $end_time = $community['end_time']['value'];
        }
        // 整理领取记录
        $data = [
            'coupon_id' => $community['coupon_id'],
            'name' => $community['name'],
            'color' => $community['color']['value'],
            'coupon_type' => $community['coupon_type']['value'],
            'reduce_price' => $community['reduce_price'],
            'discount' => $community->getData('discount'),
            'min_price' => $community['min_price'],
            'expire_type' => $community['expire_type'],
            'expire_day' => $community['expire_day'],
            'start_time' => $start_time,
            'end_time' => $end_time,
            'apply_range' => $community['apply_range'],
            'user_id' => $user['user_id'],
            'wxapp_id' => self::$wxapp_id
        ];
        return $this->transaction(function () use ($data, $community) {
            // 添加领取记录
            $status = $this->save($data);
            if ($status) {
                // 更新优惠券领取数量
                $community->setIncReceiveNum();
            }
            return $status;
        });
    }

    /**
     * 验证优惠券是否可领取
     * @param $user
     * @param Coupon $coupon
     * @return bool
     */
    private function checkReceive($user, $coupon)
    {
        if (!$coupon) {
            $this->error = '优惠券不存在';
            return false;
        }
        if (!$coupon->checkReceive()) {
            $this->error = $coupon->getError();
            return false;
        }
        // 验证是否已领取
        $userCouponIds = $this->getUserCouponIds($user['user_id']);
        if (in_array($coupon['coupon_id'], $userCouponIds)) {
            $this->error = '该优惠券已领取';
            return false;
        }
        return true;
    }

    /**
     * 订单结算优惠券列表
     * @param int $user_id 用户id
     * @param double $orderPayPrice 订单商品总金额
     * @return mixed
     * @throws \think\db\exception\DataNotFoundException
     * @throws \think\db\exception\ModelNotFoundException
     * @throws \think\exception\DbException
     */
    public static function getUserCouponList($user_id, $orderPayPrice)
    {
        // todo: 新增筛选条件: 最低消费金额
        // 获取用户可用的优惠券列表
        $list = (new self)->getList($user_id);
        $data = [];
        foreach ($list as $coupon) {
            // 最低消费金额
            if ($orderPayPrice < $coupon['min_price']) continue;
            // 有效期范围内
            if ($coupon['start_time']['value'] > time()) continue;
            $key = $coupon['user_coupon_id'];
            $data[$key] = [
                'user_coupon_id' => $coupon['user_coupon_id'],
                'name' => $coupon['name'],
                'color' => $coupon['color'],
                'coupon_type' => $coupon['coupon_type'],
                'reduce_price' => $coupon['reduce_price'],
                'discount' => $coupon['discount'],
                'min_price' => $coupon['min_price'],
                'expire_type' => $coupon['expire_type'],
                'start_time' => $coupon['start_time'],
                'end_time' => $coupon['end_time'],
            ];
            // 计算打折金额
            if ($coupon['coupon_type']['value'] == 20) {
//                $reduce_price = $orderPayPrice * ($coupon['discount'] / 10);
                $reducePrice = helper::bcmul($orderPayPrice, $coupon['discount'] / 10);
                $data[$key]['reduced_price'] = bcsub($orderPayPrice, $reducePrice, 2);
            } else
                $data[$key]['reduced_price'] = $coupon['reduce_price'];
        }
        // 根据折扣金额排序并返回
        return array_sort($data, 'reduced_price', true);
    }

}
