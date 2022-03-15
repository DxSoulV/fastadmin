<?php

namespace app\api\model;

use app\common\model\Recharge as RechargeModel;

/**
 * 充值模型类
 * Class Users
 * @package app\api\model
 */
class Recharge extends RechargeModel
{
    /**
     * 隐藏字段
     * @var array
     */
    protected $hidden = [
        'id',
        'company_id',
        'deletetime',
        'createtime',
        'updatetime'
    ];

    /**
     * 获取充值列表
     * @return bool|\PDOStatement|string|\think\Collection
     * @throws \think\db\exception\DataNotFoundException
     * @throws \think\db\exception\ModelNotFoundException
     * @throws \think\exception\DbException
     */
    public function getList()
    {
        return self::lists();
    }

    /**
     * 个人中心菜单列表
     * @return array
     */
    public function getMenus()
    {
        $menus = [
            'coupon' => [
                'name' => '会员中心',
                'url' => 'pages/coupon/coupon',
                'icon' => 'vip'
            ],
            'my_coupon' => [
                'name' => '优惠券',
                'url' => 'pages/user/coupon/coupon',
                'icon' => 'coupon'
            ],
            'dealer' => [
                'name' => '分销中心',
                'url' => 'pages/dealer/index/index',
                'icon' => 'branch-one'
            ],
            'address' => [
                'name' => '收货地址',
                'url' => 'pages/address/index',
                'icon' => 'local'
            ],
//            'sharing_order' => [
//                'name' => '拼团订单',
//                'url' => 'pages/sharing/order/index',
//                'icon' => 'pintuan'
//            ],
//            'my_bargain' => [
//                'name' => '我的砍价',
//                'url' => 'pages/bargain/index/index?tab=1',
//                'icon' => 'kanjia'
//            ],
//            'help' => [
//                'name' => '我的帮助',
//                'url' => 'pages/user/help/index',
//                'icon' => 'help'
//            ],
        ];
        // 判断分销功能是否开启
        if (DealerSettingModel::isOpen()) {
            $menus['dealer']['name'] = DealerSettingModel::getDealerTitle();
        } else {
            unset($menus['dealer']);
        }
        return $menus;
    }

}
