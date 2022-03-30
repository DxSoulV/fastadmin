<?php

namespace app\api\model;

use app\common\model\CommunityDealerSetting as DealerSettingModel;

/**
 * 订单模型
 * Class CommunityDealerSetting
 * @package app\api\model
 */
class CommunityDealerSetting extends DealerSettingModel
{
    /**
     * 隐藏字段
     * @var array
     */
    protected $hidden = [
        'id',
        'deletetime',
        'createtime',
        'updatetime',
    ];
}
