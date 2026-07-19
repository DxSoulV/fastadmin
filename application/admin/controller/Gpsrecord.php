<?php

namespace app\admin\controller;

use app\common\controller\Backend;

/**
 * 卫星打点记录管理
 *
 * @icon fa fa-map-pin
 */
class Gpsrecord extends Backend
{

    /**
     * @var \app\admin\model\GpsRecord
     */
    protected $model = null;

    // 快速搜索时执行查找的字段
    protected $searchFields = 'id,user_id,local_id,address_name';
    // 是否是关联查询
    protected $relationSearch = false;

    public function _initialize()
    {
        parent::_initialize();
        $this->model = new \app\admin\model\GpsRecord;
    }
}
