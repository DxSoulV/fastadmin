<?php

namespace app\admin\controller\device;

use app\common\controller\Backend;

/**
 * 充电桩管理
 *
 * @icon fa fa-circle-o
 */
class ChargeDevice extends Backend
{
    const MASTER_SUFFIX = "_master";

    const SLAVE_SUFFIX = "_slave";

    /**
     * ChargeDevice模型对象
     * @var \app\admin\model\ChargeDevice
     */
    protected $model = null;

    public function _initialize()
    {
        parent::_initialize();
        $this->model = new \app\admin\model\ChargeDevice;
        $this->view->assign("deviceModeList", $this->model->getDeviceModeList());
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
                    ->with(['heartbeat','community','point','company'])
                    ->where($where)
                    ->order($sort, $order)
                    ->paginate($limit);
            } else {
                if($this->is_admin) {
                    $list = $this->model
                        ->with(['heartbeat','community','point','company'])
                        ->where($where)
                        ->order($sort, $order)
                        ->paginate($limit);
                } else {

                }
            }
            foreach ($list as $row) {
                $row->getRelation('heartbeat')->visible(['voltage','port_num','port_stat']);
				$row->getRelation('community')->visible(['name']);
				$row->getRelation('point')->visible(['name']);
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
            if(empty($params['mac']))
                $params['mac'] = $params['serial_no'];
            $params['master_qrcode_str'] = hash('sha256', $params['serial_no'] . self::MASTER_SUFFIX);
            if($params['device_mode'] == 20)
                $params['slave_qrcode_str'] = hash('sha256', $params['serial_no'] . self::SLAVE_SUFFIX);
            // 如果表存在company_id字段，则自动加上company_id字段
            if(!key_exists('company_id', $params)) {
                if($this->company_id>0) {
                    $hasCompanyIdColumn = true;
                    try {
                        $this->model->column('company_id');
                    } catch (InvalidArgumentException $e) {
                        $hasCompanyIdColumn = false;
                    }
                    if($hasCompanyIdColumn)
                        $params['company_id'] = $this->company_id;
                } else {
                    $this->error("系统管理员添加必须指定企业");
                }
            }
            $result = $this->model->save($params);
            if ($result === false)
                $this->error($this->model->getError());
            $this->success();
        }
        $this->view->assign('company_id', $this->company_id);
        return $this->view->fetch();
    }

    public function import() {
        return parent::import();
    }

}
