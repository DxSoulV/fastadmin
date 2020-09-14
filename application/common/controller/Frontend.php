<?php

namespace app\common\controller;

use app\common\library\Auth;
use think\Cache;
use think\Config;
use think\Controller;
use think\Hook;
use think\Lang;
use think\Loader;
use think\Validate;

/**
 * 前台控制器基类
 */
class Frontend extends Controller
{

    /**
     * 布局模板
     * @var string
     */
    protected $layout = '';

    /**
     * 无需登录的方法,同时也就不需要鉴权了
     * @var array
     */
    protected $noNeedLogin = [];

    /**
     * 无需鉴权的方法,但需要登录
     * @var array
     */
    protected $noNeedRight = [];

    /**
     * 限制访问频率,需要登录的方法通过用户ID限制，否则通过IP限制 （可防止用户恶意调用付费API),缓存最大10天
     * @var array
     * 例[ ['login' => '10/m,30/2h'] ,表示login 方法 每分钟最多访问10次，每两小时不超过30次
     * 可用时间单位，s = 秒，m = 分钟, h = 小时, d = 天
     */

    protected $VisitFrequency = [];
    /**
     * 权限Auth
     * @var Auth
     */
     
    protected $auth = null;

    public function _initialize()
    {
        //移除HTML标签
        $this->request->filter('trim,strip_tags,htmlspecialchars');
        $modulename = $this->request->module();
        $controllername = Loader::parseName($this->request->controller());
        $actionname = strtolower($this->request->action());

        // 如果有使用模板布局
        if ($this->layout) {
            $this->view->engine->layout('layout/' . $this->layout);
        }
        $this->auth = Auth::instance();

        // token
        $token = $this->request->server('HTTP_TOKEN', $this->request->request('token', \think\Cookie::get('token')));

        $path = str_replace('.', '/', $controllername) . '/' . $actionname;
        // 设置当前请求的URI
        $this->auth->setRequestUri($path);
        // 检测是否需要验证登录
        if (!$this->auth->match($this->noNeedLogin)) {
            //初始化
            $this->auth->init($token);
            //检测是否登录
            if (!$this->auth->isLogin()) {
                $this->error(__('Please login first'), 'index/user/login');
            }
            // 判断是否需要验证权限
            if (!$this->auth->match($this->noNeedRight)) {
                // 判断控制器和方法判断是否有对应权限
                if (!$this->auth->check($path)) {
                    $this->error(__('You have no permission'));
                }
            }
            //访问频率限制,需要登录的情况
            $VisitFrequencyID = $this->auth->id;
        } else {
            // 如果有传递token才验证是否登录状态
            if ($token) {
                $this->auth->init($token);
            }
            //访问频率限制，不需要登录的情况
            $VisitFrequencyID = $this->request->ip();
        }
        $this->CheckVF($VisitFrequencyID,'/index');

        $this->view->assign('user', $this->auth->getUser());

        // 语言检测
        $lang = strip_tags($this->request->langset());

        $site = Config::get("site");

        $upload = \app\common\model\Config::upload();

        // 上传信息配置后
        Hook::listen("upload_config_init", $upload);

        // 配置信息
        $config = [
            'site'           => array_intersect_key($site, array_flip(['name', 'cdnurl', 'version', 'timezone', 'languages'])),
            'upload'         => $upload,
            'modulename'     => $modulename,
            'controllername' => $controllername,
            'actionname'     => $actionname,
            'jsname'         => 'frontend/' . str_replace('.', '/', $controllername),
            'moduleurl'      => rtrim(url("/{$modulename}", '', false), '/'),
            'language'       => $lang
        ];
        $config = array_merge($config, Config::get("view_replace_str"));

        Config::set('upload', array_merge(Config::get('upload'), $upload));

        // 配置信息后
        Hook::listen("config_init", $config);
        // 加载当前控制器语言包
        $this->loadlang($controllername);
        $this->assign('site', $site);
        $this->assign('config', $config);
    }

    /**
     * 加载语言文件
     * @param string $name
     */
    protected function loadlang($name)
    {
        $name =  Loader::parseName($name);
        Lang::load(APP_PATH . $this->request->module() . '/lang/' . $this->request->langset() . '/' . str_replace('.', '/', $name) . '.php');
    }

    /**
     * 渲染配置信息
     * @param mixed $name  键名或数组
     * @param mixed $value 值
     */
    protected function assignconfig($name, $value = '')
    {
        $this->view->config = array_merge($this->view->config ? $this->view->config : [], is_array($name) ? $name : [$name => $value]);
    }

    /**
     * 刷新Token
     */
    protected function token()
    {
        $token = $this->request->param('__token__');

        //验证Token
        if (!Validate::make()->check(['__token__' => $token], ['__token__' => 'require|token'])) {
            $this->error(__('Token verification error'), '', ['__token__' => $this->request->token()]);
        }

        //刷新Token
        $this->request->token();
    }

    /**
     * 检查访问频率
     * @param string $VisitFrequencyID
     * @param string $backurl
     */
    protected function CheckVF($VisitFrequencyID,$backurl){
        $exptime = 864000;
        $action = $this->request->action();
        $arr = array_map('strtolower', $this->VisitFrequency);
        // 是否存在
        if (!array_key_exists (strtolower($action), $arr)) {
            return false;
        }

        $actionVF = $arr[$action];
        if(!$actionVF){
            return false;
        }
        $arr = is_array($actionVF) ? $actionVF : explode(',', $actionVF);
        if (!$arr) {
            return false;
        }
        $key = "VF".$VisitFrequencyID.$this->request->controller()."/".$action;
        $vlog = Cache::get($key);
        $minoldtime = 0;
        $thistime = time();
        if($vlog) {
            foreach ($arr as $SubVF) {
                //转换表达式
                $maxVF = explode('/', $SubVF)[0];
                $timespan = explode('/', $SubVF)[1];
                if (strlen($timespan) == 1) {
                    $tunit = $timespan;
                    $tunitv = 1;
                } else {
                    $tunit = substr($timespan, -1);
                    $tunitv = substr($timespan, strlen($timespan) - 1);
                }
                $timelast = $tunitv * ['s' => 1,'m' => 60,'h' => 3600,'d' => 86400][$tunit];

                $oldtime = $thistime -  $timelast;
                $newlog = [];
                $count = 0;
                if($minoldtime ==0){
                    $minoldtime = $oldtime;
                }
                if($oldtime < $minoldtime){
                    $minoldtime = $oldtime;
                }
                //统计在过去的时间内访问了多少次
                foreach ($vlog as $t){
                    if($t >= $oldtime && $t <= $thistime){
                        $count ++;
                    }
                }
                $timedes = ['s' => '秒','m' => '分钟','h' => '小时','d' => '天'][$tunit];
                if($count >= $maxVF){
                    $this->error(__('您的访问频率超过了%s次每%s%s',$maxVF,$tunitv,__($timedes)),$backurl);
                }
            }
            //删除旧的访问记录
            foreach ($vlog as $t){
                if($t >= $minoldtime){
                    $newlog[] = $t;
                }
            }

        }
        //添加新的访问记录
        $newlog[] = $thistime;
        Cache::set($key,$newlog,$exptime);
    }
}
