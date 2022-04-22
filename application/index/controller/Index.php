<?php

namespace app\index\controller;

use app\common\controller\Frontend;

class Index extends Frontend
{

    protected $noNeedLogin = '*';
    protected $noNeedRight = '*';
    protected $layout = '';

    public function index()
    {
        // 官网重定向
//        $this->redirect('https://dev.saas.air-plus.cn/web/',302);
        return $this->view->fetch();
    }

}
