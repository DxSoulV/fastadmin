<?php

namespace app\admin\controller;

use app\common\controller\Backend;

/**
 * 前台用户操作日志
 *
 * @icon fa fa-history
 */
class Operationlog extends Backend
{

    /**
     * @var \app\admin\model\OperationLog
     */
    protected $model = null;

    // 快速搜索时执行查找的字段
    protected $searchFields = 'id,user_id,module,action';
    // 是否是关联查询
    protected $relationSearch = false;

    public function _initialize()
    {
        parent::_initialize();
        $this->model = new \app\admin\model\OperationLog;
    }
}
