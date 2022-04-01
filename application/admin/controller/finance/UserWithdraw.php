<?php

namespace app\admin\controller\finance;

use app\common\controller\Backend;
use app\common\model\user\Withdraw;

/**
 * 用户提现明细管理
 *
 * @icon fa fa-circle-o
 */
class UserWithdraw extends Backend
{

    /**
     * UserWithdraw模型对象
     * @var \app\admin\model\UserWithdraw
     */
    protected $model = null;

    /**
     * UserWithdraw模型对象
     * @var Withdraw
     */
    protected $withdrawModel = null;

    public function _initialize()
    {
        parent::_initialize();
        $this->model = new \app\admin\model\UserWithdraw;
        $this->withdrawModel = new Withdraw;
        $this->view->assign("payTypeList", $this->model->getPayTypeList($this->withdrawModel));
        $this->view->assign("applyStatusList", $this->model->getApplyStatusList($this->withdrawModel));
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
                    ->with(['users','company'])
                    ->where($where)
                    ->order($sort, $order)
                    ->paginate($limit);
            } else {
                $list = $this->model
                    ->with(['users','company'])
                    ->where('user_withdraw.company_id', 'eq', $this->company_id)
                    ->where($where)
                    ->order($sort, $order)
                    ->paginate($limit);
            }
            foreach ($list as $row) {
                $row->getRelation('users')->visible(['phone','nickName']);
				$row->getRelation('company')->visible(['shortname']);
            }
            $result = array("total" => $list->total(), "rows" => $list->items());
            return json($result);
        }
        return $this->view->fetch();
    }

    /**
     * 提现方式
     * @return mixed
     */
    public function payTypeList()
    {
        var_dump($this->withdrawModel);
        return $this->model->getPayTypeList($this->withdrawModel);
    }

    /**
     * 审核状态
     * @return mixed
     */
    public function applyStatusList()
    {
        return $this->model->getApplyStatusList($this->withdrawModel);
    }

}
