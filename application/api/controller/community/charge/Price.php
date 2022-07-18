<?php

namespace app\api\controller\community\charge;

use app\common\controller\Api;
use app\api\model\CommunityChargePrice as CommunityChargePriceModel;

/**
 * 小区-充电价格管理
 * Class Price
 * @package app\api\controller\community\charge
 */
class Price extends Api
{
    /**
     * 获取充电价格详情
     * @param $id
     * @return array
     * @throws \think\exception\DbException
     */
    public function detail($id)
    {
        $detail = (new CommunityChargePriceModel)->getDetail($id);
        if(empty($detail)) $this->error("获取电单车桩充电价格信息失败");
        return $this->renderSuccess($detail);
    }

}