<?php

namespace app\api\model\user;

use app\common\model\user\BalanceLog as BalanceLogModel;

/**
 * 用户余额变动明细模型
 * Class BalanceLog
 * @package app\api\model\user
 */
class BalanceLog extends BalanceLogModel
{
    /**
     * 隐藏字段
     * @var array
     */
    protected $hidden = [
        'users_id',
        'scene',
        'remark',
        'company_id',
        'deletetime',
//        'createtime',
    ];

    /**
     * 获取账单明细列表
     * @param $userId
     * @return \think\Paginator
     * @throws \think\exception\DbException
     */
    public function getList($userId)
    {
        // 获取列表数据
        return $this->where('users_id', '=', $userId)
            ->order(['createtime' => 'desc'])
            ->paginate(15, false, [
                'query' => request()->request()
            ]);
    }

}