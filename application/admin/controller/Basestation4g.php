<?php

namespace app\admin\controller;

use app\common\controller\Backend;

/**
 * 4G基站工参管理
 *
 * @icon fa fa-broadcast-tower
 */
class Basestation4g extends Backend
{

    /**
     * @var \app\admin\model\BaseStation4g
     */
    protected $model = null;

    // 快速搜索时执行查找的字段
    protected $searchFields = 'id,site_code,site_name,cell_name,eci,enbid';
    // 是否是关联查询
    protected $relationSearch = false;

    public function _initialize()
    {
        parent::_initialize();
        $this->model = new \app\admin\model\BaseStation4g;
    }

    /**
     * 查看
     */
    public function index()
    {
        //设置过滤方法
        $this->request->filter(['strip_tags', 'trim']);
        if ($this->request->isAjax()) {
            //如果发送的来源是Selectpage，则转发到Selectpage
            if ($this->request->request('keyField')) {
                return $this->selectpage();
            }
            list($where, $sort, $order, $offset, $limit) = $this->buildparams();
            $list = $this->model
                ->where($where)
                ->order($sort, $order)
                ->paginate($limit);
            foreach ($list as $k => $v) {
                $v->hidden(['geom']);
            }
            $result = array("total" => $list->total(), "rows" => $list->items());

            return json($result);
        }
        return $this->view->fetch();
    }
}
