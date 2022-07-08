<?php

namespace app\admin\controller\community;

use app\api\controller\user\Order;
use app\api\model\CommunityChargeOrder as OrderModel;
use app\common\controller\Backend;
use app\common\enum\community\charge\OrderStatus;
use app\common\model\BaseModel;
use app\common\model\Users;
use app\common\service\qrcode\ChargeDevice;
use think\Exception;

/**
 * 小区充电订单管理
 *
 * @icon fa fa-circle-o
 */
class CommunityChargeOrder extends Backend
{

    /**
     * CommunityChargeOrder模型对象
     * @var \app\admin\model\CommunityChargeOrder
     */
    protected $model = null;

    public function _initialize()
    {
        parent::_initialize();
        $this->model = new \app\admin\model\CommunityChargeOrder;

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
                    ->with(['community', 'point', 'users'])
                    ->where($where)
                    ->order($sort, $order)
                    ->paginate($limit);
            } else {
                $list = $this->model
                    ->with(['community', 'point', 'users'])
                    ->where('community_charge_order.company_id', 'eq', $this->company_id)
                    ->where($where)
                    ->order($sort, $order)
                    ->paginate($limit);
            }
            foreach ($list as $row) {
                $row->getRelation('community')->visible(['name']);
				$row->getRelation('point')->visible(['name']);
                $row->getRelation('users')->visible(['nickname', 'phone']);
            }
            $result = array("total" => $list->total(), "rows" => $list->items());
            return json($result);
        }
        return $this->view->fetch();
    }

    public function complete($ids = null)
    {
        $row = $this->model->get(['id' => $ids]);
        if (!$row) {
            $this->error(__('No Results were found'));
        }
        try {
            BaseModel::$company_id = $row['company_id'];
            $model = OrderModel::getUserOrderDetailByOrderNo($row['order_no'], $row['users_id']);
            // 检查订单状态
            if($model['step'] != OrderStatus::ORDER_CHARGING) {
                return $this->error("订单状态非充电中，无法结束订单，请刷新界面获取订单最新状态");
            }
            $charge_time = ceil((time() - $model['start_time']) / 60);
            if($model->settle(Users::get($row['users_id']), $charge_time)) {
                $this->success();
            } else {
                $this->error($model->getError());
            }
        } catch (Exception $e) {
            $this->error($e->getMessage());
        }
    }

}
