<?php

namespace app\common\controller;

use think\Controller;
use think\Lang;


/**
 * 项目公共控制器
 * @package app\common\controller
 */
class Base extends Controller
{
    
    public  function __construct()
    {   
        parent::__construct();
    }
    
    /**
     * 初始化
     */
    protected function _initialize()
    {
        parent::_initialize();
        
        define('M', request()->module());
        define('C', request()->controller());
        define('A', request()->action());
        // 编辑器图片上传路径
        //defined('UPLOAD_PATH') or define('UPLOAD_PATH', 'upload/'); 

        //根据首页的主题，通过cookie传递参数，设置其它页面的主题
        /*$p = strripos(A,'index');
        if($p !== false){
            $N = substr(A,$p+1);
            //config('template.tpl_replace_string.THEME',$n);
            cookie('theme',A);
        }else{
            cookie('theme','');
        }*/
        // 后台公共模板
        //$this->assign('_admin_base_layout', config('admin_base_layout'));
        // 当前配色方案
        //$this->assign('system_color', config('site.system_color'));
        // 输出弹出层参数
        //$this->assign('_pop', $this->request->param('_pop'));

    }
          
    /**
     * 空的请求
     */
    public function _empty()
    {
        $this->error("我们正在努力，敬请期待……");
        //return $this->view->fetch();
    }
    
    /**
     * 加载语言文件
     * @param string $name
     */
    protected function loadlang($name)
    {
        Lang::load(APP_PATH . $this->request->module() . '/lang/' . $this->request->langset() . '/' . str_replace('.', '/', $name) . '.php');
        //加载共用语言包
        Lang::load(APP_PATH . 'lang/' . $this->request->langset() . '/' . str_replace('.', '/', $name) . '.php');
    }
    
    /**
     * 渲染配置信息
     * @param mixed $name 键名或数组
     * @param mixed $value 值
     */
    protected function assignconfig($name, $value = '')
    {
        $this->view->config = array_merge($this->view->config ? $this->view->config : [], is_array($name) ? $name : [$name => $value]);
    }
    
}