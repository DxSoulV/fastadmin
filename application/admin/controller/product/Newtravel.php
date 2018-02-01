<?php

namespace app\admin\controller\product;

use app\common\controller\Backend;

use think\Controller;
use think\Request;

/**
 * NEW出行信息模板
 *
 * @icon fa fa-circle-o
 */
class Newtravel extends Backend
{
    
    /**
     * NewTravel模型对象
     */
    protected $model = null;

    public function _initialize()
    {
        parent::_initialize();
        $this->model = model('NewTravel');
        $this->view->assign("typeslistList", $this->model->getTypeslistList());
        $this->view->assign("travelersnumberdataList", $this->model->getTravelersnumberdataList());
        $this->view->assign("travelerinformationdataList", $this->model->getTravelerinformationdataList());
        $this->view->assign("tripinformationdataList", $this->model->getTripinformationdataList());
        $this->view->assign("backaddressdataList", $this->model->getBackaddressdataList());
        $this->view->assign("receivingaddressdataList", $this->model->getReceivingaddressdataList());
    }
    
    /**
     * 默认生成的控制器所继承的父类中有index/add/edit/del/multi五个方法
     * 因此在当前控制器中可不用编写增删改查的代码,如果需要自己控制这部分逻辑
     * 需要将application/admin/library/traits/Backend.php中对应的方法复制到当前控制器,然后进行修改
     */
    

}
