<?php

namespace app\admin\controller\community;

use app\common\controller\Backend;

/**
 * 小区信息管理
 *
 * @icon fa fa-circle-o
 */
class Community extends Backend
{
    /**
     * Community模型对象
     * @var \app\admin\model\Community
     */
    protected $model = null;
    //无需要权限判断的方法
    protected $noNeedRight = ['searchList'];

    public function _initialize()
    {
        parent::_initialize();
        $this->model = new \app\admin\model\Community;

    }

    /**
     * 默认生成的控制器所继承的父类中有index/add/edit/del/multi五个基础方法、destroy/restore/recyclebin三个回收站方法
     * 因此在当前控制器中可不用编写增删改查的代码,除非需要自己控制这部分逻辑
     * 需要将application/admin/library/traits/Backend.php中对应的方法复制到当前控制器,然后进行修改
     */


    /**
     * 查看
     */
    public function index()
    {
        //当前是否为关联查询
        $this->relationSearch = true;
        //设置过滤方法
        $this->request->filter(['strip_tags', 'trim']);
        if ($this->request->isAjax()) {
            //如果发送的来源是Selectpage，则转发到Selectpage
            if ($this->request->request('keyField')) {
                return $this->selectpage();
            }
            list($where, $sort, $order, $offset, $limit) = $this->buildparams();
            if($this->company_id==0) {
                $list = $this->model
                    ->with(['company', 'price', 'carprice'])
                    ->where($where)
                    ->order($sort, $order)
                    ->paginate($limit);
            } else {
                $list = $this->model
                    ->with(['company', 'price', 'carprice'])
                    ->where("community.company_id", "eq", $this->company_id)
                    ->where($where)
                    ->order($sort, $order)
                    ->paginate($limit);
            }
            foreach ($list as $row) {
                $row->getRelation('company')->visible(['shortname']);
                $row->getRelation('price')->visible(['name', 'time_unit', 'time_num', 'price_unit', 'price_num']);
                $row->getRelation('carprice')->visible(['name', 'price_unit', 'price_list']);
            }
            $result = array("total" => $list->total(), "rows" => $list->items());
            return json($result);
        }
        return $this->view->fetch();
    }

    /**
     * 添加
     */
    public function add()
    {
        if ($this->request->isPost()) {
            $this->token();
            $params = $this->request->param("row/a");
            $params['geostr'] = geohash_encode($params['lat'], $params['lng'], 8);
            if($this->company_id > 0) {
                $params['company_id'] = $this->company_id;
            } else {
                if(!key_exists('company_id', $params))
                    $this->error("系统管理员添加操作必须指定企业");
            }
            if(empty($params['community_charge_price_id']) && empty($params['community_car_charge_price_id'])) {
                $this->error("电单车桩和汽车桩充电价格至少设置一个");
            }
            $result = $this->model->save($params);
            if ($result === false) {
                $this->error($this->model->getError());
            }
            $this->success();
        }
        $this->view->assign('company_id', $this->company_id);
        return $this->view->fetch();
    }

    /**
     * 编辑
     */
    public function edit($ids = null)
    {
        $row = $this->model->get(['id' => $ids]);
        if (!$row) {
            $this->error(__('No Results were found'));
        }
        if ($this->request->isPost()) {
            $this->token();
            $params = $this->request->param("row/a");
            $params['geostr'] = geohash_encode($params['lat'], $params['lng'], 8);
            if(empty($params['community_charge_price_id']) && empty($params['community_car_charge_price_id'])) {
                $this->error("电单车桩和汽车桩充电价格至少设置一个");
            }
            $result = $row->save($params);
            if ($result === false) {
                $this->error($this->model->getError());
            }
            $this->success();
        }
        $this->view->assign("row", $row);
        $this->view->assign('company_id', $this->company_id);
        return $this->view->fetch();
    }

}
