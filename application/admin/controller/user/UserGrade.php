<?php

namespace app\admin\controller\user;

use app\common\controller\Backend;
use app\common\library\helper;

/**
 * 会员等级管理
 *
 * @icon fa fa-circle-o
 */
class UserGrade extends Backend
{

    /**
     * UserGrade模型对象
     * @var \app\admin\model\UserGrade
     */
    protected $model = null;

    public function _initialize()
    {
        parent::_initialize();
        $this->model = new \app\admin\model\UserGrade;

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
            if($this->company_id == 0) {
                $list = $this->model
                    ->with(['company'])
                    ->where($where)
                    ->order($sort, $order)
                    ->paginate($limit);
            } else {
                $list = $this->model
                    ->with(['company'])
                    ->where('company_id', 'eq', $this->company_id)
                    ->where($where)
                    ->order($sort, $order)
                    ->paginate($limit);
            }
            foreach ($list as $row) {
                $row->getRelation('company')->visible(['shortname']);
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
            if(helper::bccomp($params['discount'], 0) == -1 || helper::bccomp($params['discount'], 10) == 1) {
                $this->error("折扣率不在范围范围0-10");
            }
            if($this->company_id > 0) {
                $params['company_id'] = $this->company_id;
            } else {
                if(!key_exists('company_id', $params))
                    $this->error("系统管理员添加操作必须指定企业");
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
            if(helper::bccomp($params['discount'], 0) == -1 || helper::bccomp($params['discount'], 10) == 1) {
                $this->error("折扣率不在范围范围0-10");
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
