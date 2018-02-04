<?php
/**
 * Created by PhpStorm.
 * User: kaiend
 * Date: 2018-02-02
 * Time: 13:40
 */

namespace app\api\controller;


use app\common\controller\Api;

class Product extends Api
{

    public function _initialize()
    {
        parent::_initialize();
        $this->model = model('Order');
    }
    /**
     * 读取产品信息
     */
    public function index()
    {
        //设置过滤方法
        $this->request->filter(['strip_tags']);
        if ($this->request->isAjax())
        {
            //如果发送的来源是Selectpage，则转发到Selectpage
            if ($this->request->request('pkey_name'))
            {
                return $this->selectpage();
            }
            list($where, $sort, $order, $offset, $limit) = $this->buildparams();
            $total = $this->model
                ->where($where)
                ->order($sort, $order)
                ->count();

            $list = $this->model
                ->where($where)
                ->order($sort, $order)
                ->limit($offset, $limit)
                ->select();

            $result = array("total" => $total, "rows" => $list);

            return json($result);
        }
        return $this->view->fetch();
    }

}