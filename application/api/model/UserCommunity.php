<?php

namespace app\api\model;

use app\api\model\CommunityChargePoint as CommunityChargePointModel;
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
     * @param $lng
     * @param $lat
     * @return array|false|\PDOStatement|string|\think\Collection|void
     * @throws \think\exception\DbException
     */
    public function getList($user_id, $lng = 0, $lat = 0)
    {
        $userCommunityIds = $this->getUserCommunityIds($user_id);
        var_dump($userCommunityIds);
        if(empty($userCommunityIds))
            return [];
        $list = Community::all($userCommunityIds);
        if($lng>0 && $lat>0) {
            return Distance::sortByDistance($list, $lng, $lat);
        }
        return $list;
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
     * @param $lng
     * @param $lat
     * @return int|string
     * @throws \think\Exception
     */
    public function nearest($user_id, $lng, $lat)
    {
        $list = self::getList($user_id, $lng, $lat);
        $detail = [];
        $point_list = [];
        if(!empty($list)) {
            $detail = $list[0];
            $point_list = (new CommunityChargePointModel)->getList($detail['id']);
        }
        return compact('detail', 'point_list');
    }

    /**
     * 获取用户常用小区ID集
     * @param $user_id
     * @return array
     */
    public function getUserCommunityIds($user_id)
    {
        return $this->where('users_id', '=', $user_id)->column('community_id');
    }

    /**
     * 添加常用小区
     * @param $user
     * @param $community_id
     * @return bool|false|int
     * @throws \think\exception\DbException
     */
    public function associate($user, $community_id)
    {
        // 获取小区信息
        $community = Community::detail($community_id);
        // 验证优惠券是否可领取 checkAssociate
        if (!$this->checkAssociate($user, $community)) {
            return false;
        }
        // 添加
        return $this->add($user, $community);
    }

    /**
     * 移除常用小区
     * @param $user
     * @param $community_id
     * @return bool|false|int
     * @throws \think\exception\DbException
     */
    public function unassociate($user, $community_id)
    {
        // 删除
        return $this->del($user, $community_id);
    }

    /**
     * 添加常用小区
     * @param $user
     * @param Community $community
     * @return bool
     */
    private function add($user, $community)
    {
        // 新增记录
        $data = [
            'users_id' => $user['id'],
            'community_id' => $community['id'],
            'company_id' => self::$company_id
        ];
        return $this->save($data);
    }

    /**
     * 删除常用小区
     * @param $user
     * @param $community_id
     * @return bool
     */
    private function del($user, $community_id)
    {
        // 删除记录
        $data = [
            'users_id' => $user['id'],
            'community_id' => $community_id,
            'company_id' => self::$company_id
        ];
        return $this->where($data)->delete();
    }

    /**
     * 验证小区是否可绑定
     * @param $user
     * @param Community $community
     * @return bool
     */
    private function checkAssociate($user, $community)
    {
        if (!$community) {
            $this->error = '小区不存在';
            return false;
        }
        // 验证 用户所属企业 与 小区所属企业 是否一致
        if ($user['company_id'] != $community['company_id']) {
            $this->error = '用户与小区归属信息不匹配';
            return false;
        }
        // 验证是否已领取
        $userCommunityIds = $this->getUserCommunityIds($user['id']);
        if (in_array($community['id'], $userCommunityIds)) {
            $this->error = '用户添加该小区为常用小区';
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
