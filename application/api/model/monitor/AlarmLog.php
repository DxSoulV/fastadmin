<?php

namespace app\api\model\monitor;

use app\common\model\monitor\AlarmLog as AlarmLogModel;

/**
 * 告警日志模型
 * Class AlarmLog
 * @package app\api\model\alarm
 */
class AlarmLog extends AlarmLogModel
{
    /**
     * 隐藏字段
     * @var array
     */
    protected $hidden = [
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