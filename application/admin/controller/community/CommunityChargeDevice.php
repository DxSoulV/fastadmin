<?php

namespace app\admin\controller\community;

use app\admin\model\ChargeDeviceType;
use app\common\controller\Backend;
use app\common\library\helper;
use app\common\service\charge\Device as DeviceService;
use app\common\service\charge\CarDevice as CarDeviceService;
use app\common\service\qrcode\ChargeDevice;
use think\Exception;
use think\Session;

/**
 * 小区充电桩管理
 *
 * @icon fa fa-circle-o
 */
class CommunityChargeDevice extends Backend
{
    const MASTER_SUFFIX = "_master";

    const SLAVE_SUFFIX = "_slave";

    /**
     * CommunityChargeDevice模型对象
     * @var \app\admin\model\CommunityChargeDevice
     */
    protected $model = null;

    /**
     * @var \app\admin\model\Community
     */
    protected $communityModel = null;

    /**
     * @var \app\admin\model\CarChargePrice
     */
    protected $carChargePriceModel = null;

    /**
     * @var \app\admin\model\ChargeDeviceType
     */
    protected $chargeDeviceTypeModel = null;

    /**
     * @var \app\admin\model\CommunityAuthority
     */
    protected $communityAuthorityModel = null;

    /**
     * @var \app\common\service\charge\Device
     */
    protected $deviceService = null;
    /**
     * @var \app\common\service\charge\CarDevice
     */
    protected $carDeviceService = null;

    public function _initialize()
    {
        parent::_initialize();
        $this->model = new \app\admin\model\CommunityChargeDevice;
        $this->communityModel = new \app\admin\model\Community;
        $this->carChargePriceModel = new \app\admin\model\CarChargePrice;
        $this->chargeDeviceTypeModel = new ChargeDeviceType;
        $this->deviceService = new DeviceService;
        $this->carDeviceService = new CarDeviceService;
        $this->view->assign("deviceModeList", $this->model->getDeviceModeList());
        $this->view->assign("setTypeList", $this->model->getSetTypeList());
        $this->view->assign("envList", $this->model->getEnvList());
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
                    ->with(['heartbeat','type','community','point','company'])
                    ->where($where)
                    ->order($sort, $order)
                    ->paginate($limit);
            } else {
                if($this->is_admin) {
                    $list = $this->model
                        ->with(['heartbeat','type','community','point','company'])
                        ->where('community_charge_device.company_id', 'eq', $this->company_id)
                        ->where($where)
                        ->order($sort, $order)
                        ->paginate($limit);
                } else {
                    $admin_id = Session::get("admin")['id'];
                    $wherestr = sprintf("admin_ids = %d or admin_ids like '%s' or admin_ids like '%s' or admin_ids like '%s'", $admin_id, "%" . $admin_id . ",%", "%," . $admin_id . "%", "%," . $admin_id . ",%");
                    $authoritylist = $this->communityAuthorityModel->where($wherestr)->select();
                    $authoritylist = collection($authoritylist)->toArray();
                    if(!empty($authoritylist)) {
                        $communityidarr = [];
                        foreach ($authoritylist as $item) {
                            $communityidarr[] = $item["community_ids"];
                        }
                        $communityids = array_unique(explode(",", implode(",", $communityidarr)));
                    } else {
                        $communityids = [];
                    }
                    $wherestr = sprintf("community_id in (%s)", implode(",", $communityids));
                    $list = $this->model->where($wherestr)->select();
                }
            }
            foreach ($list as $row) {
                $row->getRelation('heartbeat')->visible(['voltage','port_num','port_stat']);
                $row->getRelation('type')->visible(['name']);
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
            $deviceType = $this->chargeDeviceTypeModel->getDetail($params['charge_device_type_id']);
            $community = $this->communityModel->getDetail($params['community_id']);
            $params['charge_set_ind'] = "00";
            if(helper::isCarChargeDevice($deviceType['type']) && helper::isZHCChargeDevice($deviceType['type'])) {
                $params['charge_set_ind'] = "10";
                $carPrice = $this->carChargePriceModel->getDetail($community['community_car_charge_price_id']);
                if(!empty($carPrice)) {
                    $return = $this->carDeviceService->chargeSet([
                        'serial_no' => $params['serial_no'],
                        'price' => [
                            'price_list' => $carPrice['price_list']
                        ]
                    ]);
                    if($return) $params['charge_set_ind'] = "11";
                }
            }
            if(empty($params['mac'])) {
                $params['mac'] = $params['serial_no'];
            }
            $params['master_qrcode_str'] = $params['serial_no'];
            if($params['device_mode'] == 20) {
                $params['slave_qrcode_str'] = $params['serial_no'];
            }
            $params['company_id'] = $community['company_id'];
            $result = $this->model->save($params);
            if ($result === false)
                $this->error($this->model->getError());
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
            $deviceType = $this->chargeDeviceTypeModel->getDetail($row['charge_device_type_id']);
            $community = $this->communityModel->getDetail($params['community_id']);
            $params['charge_set_ind'] = "00";
            if(helper::isCarChargeDevice($deviceType['type']) && helper::isZHCChargeDevice($deviceType['type'])) {
                $params['charge_set_ind'] = "10";
                $carPrice = $this->carChargePriceModel->getDetail($community['community_car_charge_price_id']);
                if(!empty($carPrice)) {
                    $return = $this->carDeviceService->chargeSet([
                        'serial_no' => $row['serial_no'],
                        'price' => [
                            'price_list' => $carPrice['price_list']
                        ]
                    ]);
                    if($return) $params['charge_set_ind'] = "11";
                }
            }
            $result = $row->save($params);
            if ($result === false)
                $this->error($this->model->getError());
            $this->success();
        }
        $this->view->assign("row", $row);
        $this->view->assign('company_id', $this->company_id);
        return $this->view->fetch();
    }

    /**
     * 费率设置
     */
    public function chargeset($ids = null)
    {
        $row = $this->model->get(['id' => $ids]);
        if (!$row) {
            $this->error(__('No Results were found'));
        }
        try {
            $deviceType = $this->chargeDeviceTypeModel->getDetail($row['charge_device_type_id']);
            $community = $this->communityModel->getDetail($row['community_id']);
            $save['charge_set_ind'] = "00";
            if(helper::isCarChargeDevice($deviceType['type']) && helper::isZHCChargeDevice($deviceType['type'])) {
                $save['charge_set_ind'] = "10";
                $carPrice = $this->carChargePriceModel->getDetail($community['community_car_charge_price_id']);
                if(!empty($carPrice)) {
                    $return = $this->carDeviceService->chargeSet([
                        'serial_no' => $row['serial_no'],
                        'price' => [
                            'price_list' => $carPrice['price_list']
                        ]
                    ]);
                    if($return) {
                        $save['charge_set_ind'] = "11";
                        $result = $row->save($save);
                        if ($result === false)
                            $this->error($this->model->getError());
                    } else {
                        $this->error($this->carDeviceService->getMessage());
                    }
                }
            }
            $this->success();
        } catch (Exception $e) {
            $this->error($e->getMessage());
        }
    }

    /**
     * 生成二维码
     */
    public function qrcode($ids = null)
    {
        $row = $this->model->get(['id' => $ids]);
        if (!$row) {
            $this->error(__('No Results were found'));
        }
        try {
            $chargeDeviceService = new ChargeDevice($row['company_id']);
            $save['master_qrcode_path'] = $chargeDeviceService->generateQrcode($row);
            $save['master_qrcode_image'] = str_replace(ROOT_PATH . "public", "", $save['master_qrcode_path']);
            if($row['device_mode'] == 20) {
                $save['slave_qrcode_path'] = $chargeDeviceService->generateQrcode($row, true);
                $save['slave_qrcode_image'] = str_replace(ROOT_PATH . "public", "", $save['slave_qrcode_path']);
            }
            $result = $row->save($save);
            if ($result === false) {
                $this->error($this->model->getError());
            }
            $this->success();
        } catch (Exception $e) {
            $this->error($e->getMessage());
        }
    }

    public function setting($ids = null)
    {
        $row = $this->model->get(['id' => $ids]);
        if (!$row) {
            $this->error(__('No Results were found'));
        }
        if ($this->request->isPost()) {
            $params = $this->request->param("row/a");
            switch ($params['set_type']) {
                case 10:
                    switch ($params['env']) {
                        case 10:        // dev
                            $params['ip'] = "dev." . $params['ip'];
                            break;
                        case 20:        // stage
                            $params['ip'] = "stage." . $params['ip'];
                            break;
                        case 30:        // prod
                            // do nothing
                            break;
                        case 40:        // third server domain
                            $params['ip'] = $params['third_ip'];
                            break;
                        default:
                            $this->error("环境不支持");
                    }
                    // 给设备下发指令
                    if($this->deviceService->changeip($params)) {
                        $this->success($this->deviceService->getMessage());
                    } else {
                        $msg = $this->deviceService->getMessage();
                        if($msg == "接收数据超时") {
                            $this->success();
                        } else {
                            $this->error($msg);
                        }
                    }
                case 20:
                case 30:
                    $this->error("暂未实现该设置");
                default:
                    $this->error("不支持的设置");
            }
        }
        $row['ip'] = str_replace("https://", "", str_replace("dev.", "", str_replace("stage.", "", trim(base_domain(), "/"))));
        $this->view->assign("row", $row);
        return $this->view->fetch();
    }

    public function import() {
        return parent::import();
    }

}
