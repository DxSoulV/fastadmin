<?php

namespace app\api\model\user;

use app\common\model\user\PowersLog as PowersLogModel;

/**
 * 用户余额变动明细模型
 * Class PowersLog
 * @package app\api\model\user
 */
class PowersLog extends PowersLogModel
{
    // 自动写入时间戳字段
    protected $autoWriteTimestamp = 'int';
    // 定义时间戳字段名
    protected $createTime = 'createtime';
    protected $updateTime = 'updatetime';

    /**
     * 隐藏字段
     * @var array
     */
    protected $hidden = [
        'users_id',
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