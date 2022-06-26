<?php

namespace app\admin\controller\monitor;

use app\common\controller\Backend;
use think\Db;

/**
 * 入梯监控告警管理
 *
 * @icon fa fa-circle-o
 */
class MonitorDeviceAlarm extends Backend
{

    /**
     * MonitorDeviceAlarm模型对象
     * @var \app\admin\model\MonitorDeviceAlarm
     */
    protected $model = null;

    public function _initialize()
    {
        parent::_initialize();
        $this->model = new \app\admin\model\MonitorDeviceAlarm;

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
//                $total = $this->model
//                    ->group('event_id')
//                    ->where($where)
//                    ->count();
                $total = Db::name("monitor_device_alarm")->group('event_id')->where($where)->count();
                $list = $this->model
                    ->with(['users','label','point','community','company'])
                    ->group('event_id')
                    ->where($where)
                    ->order($sort, $order)
                    ->limit($offset, $limit)
                    ->select();
            } else {
//                $total = $this->model
//                    ->group('event_id')
//                    ->where('community.company_id', 'eq', $this->company_id)
//                    ->where($where)
//                    ->count();
                $total = Db::name("monitor_device_alarm")->group('event_id')->where($where)->where('community.company_id', 'eq', $this->company_id)->count();
                $list = $this->model
                    ->with(['users','label','point','community','company'])
                    ->group('event_id')
                    ->where('community.company_id', 'eq', $this->company_id)
                    ->where($where)
                    ->order($sort, $order)
                    ->select();
            }
            foreach ($list as $row) {
                $row->getRelation('users')->visible(['phone','nickName']);
				$row->getRelation('label')->visible(['label_no','resident_name','room_no']);
				$row->getRelation('point')->visible(['name']);
				$row->getRelation('community')->visible(['name']);
				$row->getRelation('company')->visible(['shortname']);
            }
            $result = array("total" => $total, "rows" => $list);
            return json($result);
        }
        return $this->view->fetch();
    }

}
