<?php

namespace app\api\model;

use app\common\model\Community as CommunityModel;

/**
 * 小区模型
 * Class Coupon
 * @package app\api\model
 */
class Community extends CommunityModel
{
    /**
     * 隐藏字段
     * @var array
     */
    protected $hidden = [
        'geostr',
        'admin_ids',
        'users_ids',
        'company_id',
        'community_charge_price_id',
        'deletetime',
        'createtime',
        'updatetime',
    ];

    /**
     * 获取小区列表
     * @param $longitude
     * @param $latitude
     * @param $limit
     * @return array|bool|\PDOStatement|string|\think\Collection
     * @throws \think\db\exception\DataNotFoundException
     * @throws \think\db\exception\ModelNotFoundException
     * @throws \think\exception\DbException
     */
    public function getList($longitude = '', $latitude = '', $limit = false)
    {
        $geostr = geohash_encode($latitude, $longitude, 5);
        // 获取数量
        $limit != false && $this->limit($limit);
        // 获取门店列表数据
        $data = $this->where('geostr', 'LIKE', '%'. $geostr .'%')
            ->order(['id' => 'desc'])
            ->select();
        // 根据距离排序
        if (!empty($longitude) && !empty($latitude)) {
            return Distance::sortByDistance($data, $longitude, $latitude);
        }
        return $data;
    }

    public function getDetail($id)
    {
        return self::detail($id);
    }

}
