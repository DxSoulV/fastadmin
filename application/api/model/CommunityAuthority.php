<?php

namespace app\api\model;

use app\common\model\CommunityAuthority as CommunityAuthorityModel;

/**
 * 小区授权模型
 * Class CommunityAuthority
 * @package app\api\model
 */
class CommunityAuthority extends CommunityAuthorityModel
{
    /**
     * 隐藏字段
     * @var array
     */
    protected $hidden = [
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

    public function getAuthAdminList()
    {

    }

    public function getAuthUserList($communityId)
    {
        // 获取列表
        $result =  $this->whereOr('community_ids', 'eq', $communityId)
            ->whereOr('community_ids', 'LIKE', '%,'. $communityId .'%')
            ->whereOr('community_ids', 'LIKE', '%'. $communityId .',%')
            ->whereOr('community_ids', 'LIKE', '%,'. $communityId .',%')
            ->select();
        $authoritylist = collection($result)->toArray();
        if(!empty($authoritylist)) {
            $userIdArr = [];
            foreach ($authoritylist as $item) {
                $userIdArr[] = $item["users_ids"];
            }
            $userIds = array_unique(explode(",", implode(",", $userIdArr)));
        } else {
            $userIds = [];
        }
        return $userIds;
    }

}
