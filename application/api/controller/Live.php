<?php

namespace app\api\controller;

use app\common\controller\Api;

/**
 * 直播接口
 */
class Live extends Api
{

    //如果$noNeedLogin为空表示所有接口都需要登录才能请求
    //如果$noNeedRight为空表示所有接口都需要验证权限才能请求
    //如果接口已经设置无需登录,那也就无需鉴权了
    //
    // 无需登录的接口,*表示全部
    protected $noNeedLogin = ['test1'];
    // 无需鉴权的接口,*表示全部
    protected $noNeedRight = ['test2'];

    public function _initialize()
    {
        parent::_initialize();
        $this->model = model('live');
    }

    /**
     * 读取产品信息
     */
    public function index()
    {
        //设置过滤方法
        $this->request->filter(['strip_tags']);
//        if ($this->request->isAjax())
//        {
        //如果发送的来源是Selectpage，则转发到Selectpage
        if ($this->request->request('pkey_name')) {
            return $this->selectpage();
        }


        list($where, $sort, $order, $offset, $limit) = $this->buildparams();

//        $pagesize = $this->request->request("per_page");

//        print_r($this->request->request("status"));
//        exit();
        if ($this->request->request("status")) {
            $where = array(
                'status' => $this->request->request("status"),
            );
        }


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
//        return ($where);


        //  }
//        return $this->view->fetch();
    }

    /**
     * 无需登录的接口
     *
     */
    public function test1()
    {
        $this->success('返回成功', ['action' => 'test1']);
    }

    /**
     * 需要登录的接口
     *
     */
    public function test2()
    {
//        $this->success('返回成功', ['action' => 'test2']);

    }

    /**
     * 需要登录且需要验证有相应组的权限
     *
     */
    public function test3()
    {
        $this->success('返回成功', ['action' => 'test3']);
    }

}
