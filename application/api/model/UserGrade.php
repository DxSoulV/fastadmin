<?php

namespace app\api\model;

use app\common\model\UserGrade as UserGradeModel;

/**
 * 会员等级模型类
 * Class UserGrade
 * @package app\api\model
 */
class UserGrade extends UserGradeModel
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
//        'pay_money',
//        'discount',
        'status'
    ];

    public function detail($id)
    {
        return self::get($id);
    }

    /**
     * 获取列表
     * @return UserGrade|null
     * @throws \think\exception\DbException
     */
    public function getList()
    {
        return self::lists();
    }

}
