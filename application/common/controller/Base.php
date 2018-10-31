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
        $p = strripos(A,'index');
        if($p !== false){
            $N = substr(A,$p+1);
            //config('template.tpl_replace_string.THEME',$n);
            cookie('theme',A);
        }else{
            cookie('theme','');
        }
        // 后台公共模板
        //$this->assign('_admin_base_layout', config('admin_base_layout'));
        // 当前配色方案
        $this->assign('system_color', config('site.system_color'));
        // 输出弹出层参数
        $this->assign('_pop', $this->request->param('_pop'));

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
    
    /**
     * 生成查询所需要的条件,排序方式
     * @param mixed $searchfields 快速查询的字段
     * @param boolean $relationSearch 是否关联查询
     * @return array
     */
    protected function buildparams($searchfields = null, $relationSearch = null)
    {
        $searchfields = is_null($searchfields) ? $this->searchFields : $searchfields;
        $relationSearch = is_null($relationSearch) ? $this->relationSearch : $relationSearch;
        $search = $this->request->get("search", '');
        $filter = $this->request->get("filter", '');
        $op = $this->request->get("op", '', 'trim');
        $sort = $this->request->get("sort", "id");
        $order = $this->request->get("order", "DESC");
        $offset = $this->request->get("offset", 0);
        $limit = $this->request->get("limit", 0);
        $filter = json_decode($filter, TRUE);
        $op = json_decode($op, TRUE);
        $filter = $filter ? $filter : [];
        $where = [];
        $tableName = '';
        if ($relationSearch)
        {
            if (!empty($this->model))
            {
                $tableName = $this->model->getQuery()->getTable() . ".";
            }
            $sort = stripos($sort, ".") === false ? $tableName . $sort : $sort;
        }
        $adminIds = $this->getDataLimitUserIds();
        if (is_array($adminIds))
        {
            $where[] = [$tableName . $this->dataLimitField, 'in', $adminIds];
        }
        if ($search)
        {
            $searcharr = is_array($searchfields) ? $searchfields : explode(',', $searchfields);
            foreach ($searcharr as $k => &$v)
            {
                $v = stripos($v, ".") === false ? $tableName . $v : $v;
            }
            unset($v);
            $where[] = [implode("|", $searcharr), "LIKE", "%{$search}%"];
        }
        foreach ($filter as $k => $v)
        {
            $sym = isset($op[$k]) ? $op[$k] : '=';
            if (stripos($k, ".") === false)
            {
                $k = $tableName . $k;
            }
            $v = !is_array($v) ? trim($v) : $v;
            $sym = strtoupper(isset($op[$k]) ? $op[$k] : $sym);
            switch ($sym)
            {
                case '=':
                case '!=':
                    $where[] = [$k, $sym, (string) $v];
                    break;
                case 'LIKE':
                case 'NOT LIKE':
                case 'LIKE %...%':
                case 'NOT LIKE %...%':
                    $where[] = [$k, trim(str_replace('%...%', '', $sym)), "%{$v}%"];
                    break;
                case '>':
                case '>=':
                case '<':
                case '<=':
                    $where[] = [$k, $sym, intval($v)];
                    break;
                case 'FINDIN':
                case 'FIND_IN_SET':
                    $where[] = "FIND_IN_SET('{$v}', `{$k}`)";
                    break;
                case 'IN':
                case 'IN(...)':
                case 'NOT IN':
                case 'NOT IN(...)':
                    $where[] = [$k, str_replace('(...)', '', $sym), is_array($v) ? $v : explode(',', $v)];
                    break;
                case 'BETWEEN':
                case 'NOT BETWEEN':
                    $arr = array_slice(explode(',', $v), 0, 2);
                    if (stripos($v, ',') === false || !array_filter($arr))
                        continue;
                        //当出现一边为空时改变操作符
                        if ($arr[0] === '')
                        {
                            $sym = $sym == 'BETWEEN' ? '<=' : '>';
                            $arr = $arr[1];
                        }
                        else if ($arr[1] === '')
                        {
                            $sym = $sym == 'BETWEEN' ? '>=' : '<';
                            $arr = $arr[0];
                        }
                        $where[] = [$k, $sym, $arr];
                        break;
                case 'RANGE':
                case 'NOT RANGE':
                    $v = str_replace(' - ', ',', $v);
                    $arr = array_slice(explode(',', $v), 0, 2);
                    if (stripos($v, ',') === false || !array_filter($arr))
                        continue;
                        //当出现一边为空时改变操作符
                        if ($arr[0] === '')
                        {
                            $sym = $sym == 'RANGE' ? '<=' : '>';
                            $arr = $arr[1];
                        }
                        else if ($arr[1] === '')
                        {
                            $sym = $sym == 'RANGE' ? '>=' : '<';
                            $arr = $arr[0];
                        }
                        $where[] = [$k, str_replace('RANGE', 'BETWEEN', $sym) . ' time', $arr];
                        break;
                case 'LIKE':
                case 'LIKE %...%':
                    $where[] = [$k, 'LIKE', "%{$v}%"];
                    break;
                case 'NULL':
                case 'IS NULL':
                case 'NOT NULL':
                case 'IS NOT NULL':
                    $where[] = [$k, strtolower(str_replace('IS ', '', $sym))];
                    break;
                default:
                    break;
            }
        }
        $where = function($query) use ($where) {
            foreach ($where as $k => $v)
            {
                if (is_array($v))
                {
                    call_user_func_array([$query, 'where'], $v);
                }
                else
                {
                    $query->where($v);
                }
            }
        };
        return [$where, $sort, $order, $offset, $limit];
    }
    
    
    
}