<?php

namespace app\common\model;

/**
 * 会员等级模型类
 * Class UserGrade
 * @package app\common\model
 */
class UserGrade extends BaseModel
{
    protected $name = 'user_grade';

    /**
     * 充值列表
     * @return \app\api\model\UserGrade|null
     * @throws \think\exception\DbException
     */
    public static function lists()
    {
        return (new self)->order(['pay_money' => 'desc'])->select();
    }

}
