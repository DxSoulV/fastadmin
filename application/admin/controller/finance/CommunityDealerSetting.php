<?php

namespace app\admin\controller\finance;

use app\common\controller\Backend;

/**
 * 小区分润设置
 *
 * @icon fa fa-circle-o
 */
class CommunityDealerSetting extends Backend
{

    /**
     * CommunityDealerSetting模型对象
     * @var \app\admin\model\CommunityDealerSetting
     */
    protected $model = null;

    public function _initialize()
    {
        parent::_initialize();
        $this->model = new \app\admin\model\CommunityDealerSetting;
        $this->view->assign("partnerNumList", $this->model->getPartnerNumList());
        $this->view->assign("partnerTypeList", $this->model->getPartnerTypeList());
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
                    ->with(['company','community','admin','admintwo','adminthree','adminfour','adminfive','users','userstwo','usersthree','usersfour','usersfive'])
                    ->where($where)
                    ->order($sort, $order)
                    ->paginate($limit);
            } else {
                if($this->is_admin) {
                    $list = $this->model
                        ->with(['company','community','admin','admintwo','adminthree','adminfour','adminfive','users','userstwo','usersthree','usersfour','usersfive'])
                        ->where("community_dealer_setting.company_id", "eq", $this->company_id)
                        ->where($where)
                        ->order($sort, $order)
                        ->paginate($limit);
                } else {
                    // todo
                }
            }
            foreach ($list as $row) {
                $row->getRelation('company')->visible(['shortname']);
				$row->getRelation('community')->visible(['name']);
				$row->getRelation('admin')->visible(['nickname']);
				$row->getRelation('users')->visible(['phone','nickName']);
                $row->getRelation('admintwo')->visible(['nickname']);
                $row->getRelation('userstwo')->visible(['phone','nickName']);
                $row->getRelation('adminthree')->visible(['nickname']);
                $row->getRelation('usersthree')->visible(['phone','nickName']);
                $row->getRelation('adminfour')->visible(['nickname']);
                $row->getRelation('usersfour')->visible(['phone','nickName']);
                $row->getRelation('adminfive')->visible(['nickname']);
                $row->getRelation('usersfive')->visible(['phone','nickName']);
            }
            $result = array("total" => $list->total(), "rows" => $list->items());
            return json($result);
        }
        $this->view->assign("company_id", $this->company_id);
        return $this->view->fetch();
    }

}
