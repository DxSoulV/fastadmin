<?php

namespace app\admin\controller\dealer;

use app\common\controller\Backend;
use fast\Random;
use think\Cache;
use think\Db;
use think\Validate;

/**
 * 分销设置管理
 *
 * @icon fa fa-circle-o
 */
class DealerSetting extends Backend
{

    /**
     * DealerSetting模型对象
     * @var \app\admin\model\DealerSetting
     */
    protected $model = null;

    public function _initialize()
    {
        parent::_initialize();
        $this->model = new \app\admin\model\DealerSetting;
        $this->view->assign("becomeCondList", $this->model->getBecomeCondList());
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
            $list = $this->model
                    ->with(['company'])
                    ->where($where)
                    ->order($sort, $order)
                    ->paginate($limit);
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
            if($params['commission_type'] == 10 && empty($params['commission_amount'])) {
                $this->error("请输入佣金金额");
            } else if($params['commission_type'] == 20 && empty($params['commission_percent'])) {
                $this->error("请输入佣金比例");
            }
            if(!key_exists('settle_type', $params) || empty($params['settle_type'][0])) {
                $this->error("请选择结算方式");
            }
            $params['settle_type'] = implode(",", $params['settle_type']);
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
            if($params['commission_type'] == 10 && empty($params['commission_amount'])) {
                $this->error("请输入佣金金额");
            } else if($params['commission_type'] == 20 && empty($params['commission_percent'])) {
                $this->error("请输入佣金比例");
            }
            if(!key_exists('settle_type', $params) || empty($params['settle_type'][0])) {
                $this->error("请选择结算方式");
            }
            $params['settle_type'] = implode(",", $params['settle_type']);
            $result = $row->save($params);
            if ($result === false) {
                $this->error($this->model->getError());
            }
            Cache::tag('cache')->set('dealer_setting_' . $row['company_id'], "");
            $this->success();
        }
        $this->view->assign("row", $row);
        return $this->view->fetch();
    }

}
