<?php

namespace app\api\model;

use app\common\model\CommunityMonitorLabel as CommunityMonitorLabelModel;
use think\Exception;

/**
 * 小区监控标签模型
 * Class CommunityMonitorLabel
 * @package app\api\model
 */
class CommunityMonitorLabel extends CommunityMonitorLabelModel
{
    /**
     * 隐藏字段
     * @var array
     */
    protected $hidden = [
        'id',
        'community_id',
        'company_id',
        'deletetime',
        'createtime',
        'updatetime',
    ];

    /**
     * @throws \think\exception\DbException
     * @throws Exception
     */
    public function getDetail($where)
    {
        $detail = self::detail($where);
        if(empty($detail)) {
            $this->error = "监控标签不存在";
            return null;
        }
        return $detail;
    }

}
