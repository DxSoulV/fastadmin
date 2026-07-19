<?php

namespace app\admin\controller;

use app\common\controller\Backend;

/**
 * 信号采集记录管理
 *
 * @icon fa fa-signal
 */
class Signalrecord extends Backend
{

    /**
     * @var \app\admin\model\SignalRecord
     */
    protected $model = null;

    // 快速搜索时执行查找的字段
    protected $searchFields = 'id,user_id,local_id,slot';
    // 是否是关联查询
    protected $relationSearch = false;

    public function _initialize()
    {
        parent::_initialize();
        $this->model = new \app\admin\model\SignalRecord;
    }
}
