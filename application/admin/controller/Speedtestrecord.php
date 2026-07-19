<?php

namespace app\admin\controller;

use app\common\controller\Backend;

/**
 * 测速记录管理
 *
 * @icon fa fa-tachometer
 */
class Speedtestrecord extends Backend
{

    /**
     * @var \app\admin\model\SpeedTestRecord
     */
    protected $model = null;

    // 快速搜索时执行查找的字段
    protected $searchFields = 'id,user_id,local_id,network_type';
    // 是否是关联查询
    protected $relationSearch = false;

    public function _initialize()
    {
        parent::_initialize();
        $this->model = new \app\admin\model\SpeedTestRecord;
    }
}
