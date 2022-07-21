<?php

namespace app\admin\controller\community;

use app\common\controller\Backend;
use app\common\library\helper;
use think\Db;
use think\exception\PDOException;

/**
 * 汽车充电价格管理
 *
 * @icon fa fa-circle-o
 */
class CarChargePrice extends Backend
{

    /**
     * CarChargePrice 模型对象
     * @var \app\admin\model\CarChargePrice
     */
    protected $model = null;

    /**
     * Community 模型对象
     * @var \app\admin\model\Community
     */
    protected $communityModel = null;

    /**
     * CommunityChargeDevice 模型对象
     * @var \app\admin\model\CommunityChargeDevice
     */
    protected $deviceModel = null;


    public function _initialize()
    {
        parent::_initialize();
        $this->model = new \app\admin\model\CarChargePrice;
        $this->communityModel = new \app\admin\model\Community;
        $this->deviceModel = new \app\admin\model\CommunityChargeDevice;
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
            if($this->company_id > 0) {
                $params['company_id'] = $this->company_id;
            } else {
                if(!key_exists('company_id', $params))
                    $this->error("系统管理员添加操作必须指定企业");
            }
            $priceList = json_decode($params['price_list'], true);
            foreach ($priceList as $item) {
                if(empty($item['start'])) {
                    $this->error("所有起始时间必须设置");
                }
                if(empty($item['end'])) {
                    $this->error("所有结束时间必须设置");
                }
                if(empty($item['power_price'])) {
                    $this->error("所有电费单价必须设置");
                }
                if(empty($item['service_price'])) {
                    $this->error("所有服务费单价必须设置");
                }
            }
            unset($params["row[price_list"]);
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
            $transactionInd = false;
            $deviceTemp = true;
            if($params['price_list'] != $row['price_list']) {
                $this->model->startTrans();
                $communityList = $this->communityModel
                    ->where("community_car_charge_price_id", "eq", $ids)
                    ->select();
                if(!empty($communityList)) {
                    $where = [
                        "community_id" => ["IN", array_column($communityList, 'id')]
                    ];
                    $deviceTemp = $this->deviceModel->save(['charge_set_ind'=>"10"], $where);
                    $transactionInd = true;
                }
            }
            $result = $row->save($params);
            if ($result===false || $deviceTemp===false) {;
                if($transactionInd) $this->model->rollback();
                $this->error($this->model->getError());
            }
            if($transactionInd) $this->model->commit();
        }
        $this->view->assign("row", $row);
        $this->view->assign('company_id', $this->company_id);
        return $this->view->fetch();
    }

    /**
     * 删除
     */
    public function del($ids = "")
    {
        if (!$this->request->isPost()) {
            $this->error(__("Invalid parameters"));
        }
        $row = $this->model->get(['id' => $ids]);
        if($this->communityModel->where("community_car_charge_price_id", "eq", $ids)->count() > 0) {
            $this->error("价格【" . $row['name'] . "】存在绑定的小区，不可删除该价格");
        }
        $ids = $ids ? $ids : $this->request->post("ids");
        if ($ids) {
            $pk = $this->model->getPk();
            $adminIds = $this->getDataLimitAdminIds();
            if (is_array($adminIds)) {
                $this->model->where($this->dataLimitField, 'in', $adminIds);
            }
            $list = $this->model->where($pk, 'in', $ids)->select();

            $count = 0;
            Db::startTrans();
            try {
                foreach ($list as $k => $v) {
                    $count += $v->delete();
                }
                Db::commit();
            } catch (PDOException $e) {
                Db::rollback();
                $this->error($e->getMessage());
            } catch (Exception $e) {
                Db::rollback();
                $this->error($e->getMessage());
            }
            if ($count) {
                $this->success();
            } else {
                $this->error(__('No rows were deleted'));
            }
        }
        $this->error(__('Parameter %s can not be empty', 'ids'));
    }

}
