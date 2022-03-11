<?php

namespace app\api\model;

use app\common\model\CommunityPoint as CommunityPointModel;

/**
 * 小区充电点模型
 * Class CommunityPoint
 * @package app\api\model
 */
class CommunityPoint extends CommunityPointModel
{
    /**
     * 隐藏字段
     * @var array
     */
    protected $hidden = [
        'company_id',
        'deletetime',
        'createtime',
        'updatetime',
    ];

    /**
     * 获取小区充电点列表
     * @param $community_id
     * @return bool|\PDOStatement|string|\think\Collection
     * @throws \think\db\exception\DataNotFoundException
     * @throws \think\db\exception\ModelNotFoundException
     * @throws \think\exception\DbException
     */
    public function getList($community_id)
    {
        return $this->where('community_id', '=', $community_id)
            ->where('deletetime IS NULL')
            ->select();
    }

    /**
     * 获取小区充电点数量
     * @param $community_id
     * @return int|string
     * @throws \think\Exception
     */
    public function getCount($community_id)
    {
        return $this->where('community_id', '=', $community_id)
            ->count();
    }

}
