<?php

namespace app\common\model;

use app\common\exception\BaseException;
use think\Cache;
use think\exception\PDOException;
use think\Model;
use think\Request;
use think\Session;
use Redis;

/**
 * 模型基类
 * Class BaseModel
 * @package app\common\model
 */
class BaseModel extends Model
{
    public static $redis = null;
    public static $wxapp_id;
    public static $company_id = 0;
    public static $base_url;

    protected $alias = '';

    /**
     * 模型基类初始化
     */
    public static function init()
    {
        parent::init();
        // 初始化redis
        self::redis_init();
        // 获取当前域名
        self::$base_url = base_url();
        // 后期静态绑定company_id
        self::bindCompanyId();
        // 后期静态绑定wxapp_id
//        self::bindWxappId();
    }

    public static function redis_init()
    {
        // 初始化redis
        if(self::$redis == null) {
            self::$redis = new Redis();
            self::$redis -> pconnect("127.0.0.1");
        }
    }

    /**
     * 获取当前调用的模块名称
     * 例如：admin, api, store, task
     * @return string|bool
     */
    protected static function getCalledModule()
    {
        if (preg_match('/app\\\(\w+)/', get_called_class(), $class)) {
            return $class[1];
        }
        return false;
    }

    /**
     * 后期静态绑定类名称
     * 用于定义全局查询范围的wxapp_id条件
     * 子类调用方式:
     *   非静态方法:  self::$wxapp_id
     *   静态方法中:  $self = new static();   $self::$wxapp_id
     */
    private static function bindWxappId()
    {
        if ($module = self::getCalledModule()) {
            $callfunc = 'set' . ucfirst($module) . 'WxappId';
            method_exists(new self, $callfunc) && self::$callfunc();
        }
    }

    /**
     * 后期静态绑定类名称
     * 用于定义全局查询范围的company_id条件
     * 子类调用方式:
     *   非静态方法:  self::$company_id
     *   静态方法中:  $self = new static();   $self::$company_id
     */
    private static function bindCompanyId()
    {
        if ($module = self::getCalledModule()) {
            $callfunc = 'set' . ucfirst($module) . 'CompanyId';
            method_exists(new self, $callfunc) && self::$callfunc();
        }
    }

    /**
     * 设置wxapp_id (store模块)
     */
    protected static function setStoreWxappId()
    {
        $session = Session::get('yoshop_store');
        self::$wxapp_id = $session ? $session['wxapp']['wxapp_id'] : null;
    }

    /**
     * 设置wxapp_id (api模块)
     */
    protected static function setApiWxappId()
    {
        $request = Request::instance();
        self::$wxapp_id = Wxapp::getMappingWxappId(['app_id' => $request->param('app_id')]);
        $wxapp_arr = Wxapp::getWxappCache(self::$wxapp_id);
        self::$company_id = $wxapp_arr['company_id'];
    }

    /**
     * 设置company_id (api模块)
     * @throws BaseException
     */
    protected static function setApiCompanyId()
    {
        $request = Request::instance();
        $param = $request->param();
        if(key_exists('app_id', $param)) {
            self::$wxapp_id = Wxapp::getMappingWxappId(['app_id' => $param['app_id']]);
            $wxapp_arr = Wxapp::getWxappCache(self::$wxapp_id);
            if(empty($wxapp_arr))
                throw new BaseException(['msg' => '小程序信息不存在']);
            self::$company_id = $wxapp_arr['company_id'];
        } else if(key_exists('token', $param)) {
            $user_id = Cache::get($param['token']);
            if(empty($user_id))
                throw new BaseException(['msg' => 'token过期', 'code'=>-1]);
            $users = Users::detail($user_id);
            if(empty($users))
                throw new BaseException(['msg' => '用户不存在']);
            self::$company_id = $users['company_id'];
        } else if(key_exists('serial_no', $param)) {
            $device = CommunityChargeDevice::detail(['serial_no' => $param['serial_no']]);
            if(empty($device))
                throw new BaseException(['msg' => "设备序列号 {$param['serial_no']} 不存在"]);
            self::$company_id = $device['company_id'];
        } else if(key_exists('order_no', $param)) {
            $order = CommunityChargeOrder::detail($param['order_no']);
            if(empty($order))
                throw new BaseException(['msg' => "订单 {$param['order_no']} 不存在"]);
            self::$company_id = $order['company_id'];
        } else if(key_exists('cameraId', $param)) {
            $monitorDevice = CommunityMonitorDevice::detail(['serial_no' => $param['cameraId']]);
            if(empty($monitorDevice))
                throw new BaseException(['msg' => "告警设备 {$param['cameraId']} 不存在"]);
            self::$company_id = $monitorDevice['company_id'];
        }
        if(self::$company_id == 0)
            throw new BaseException(['msg' => 'Company初始化失败']);
    }

    /**
     * 定义全局的查询范围
     * @param \think\db\Query $query
     */
    protected function base($query)
    {
        if (self::$company_id>0 && $this->hasCompanyIdColumn($query)) {
            $query->where($query->getTable() . '.company_id', 'eq', self::$company_id);
        }
        if($this->hasDeletetimeColumn($query)) {
            $query->where($query->getTable() . '.deletetime', 'exp', 'IS NULL');
        }
    }

    /**
     * 判断表是否包含字段company_id
     * @param \think\db\Query $query
     */
    protected function hasCompanyIdColumn($query)
    {
        try {
            $query->column('company_id');
        } catch (PDOException $e) {
            return false;
        }
        return true;
    }

    /**
     * 判断表是否包含字段deletetime
     * @param \think\db\Query $query
     */
    protected function hasDeletetimeColumn($query)
    {
        try {
            $query->column('deletetime');
        } catch (PDOException $e) {
            return false;
        }
        return true;
    }

    /**
     * 设置默认的检索数据
     * @param $query
     * @param array $default
     * @return array
     */
    protected function setQueryDefaultValue(&$query, $default = [])
    {
        $data = array_merge($default, $query);
        foreach ($query as $key => $val) {
            if (empty($val) && isset($default[$key])) {
                $data[$key] = $default[$key];
            }
        }
        return $data;
    }

    /**
     * 设置基础查询条件（用于简化基础alias和field）
     * @test 2019-4-25
     * @param string $alias
     * @param array $join
     * @return BaseModel
     */
    public function setBaseQuery($alias = '', $join = [])
    {
        // 设置别名
        $aliasValue = $alias ?: $this->alias;
        $model = $this->alias($aliasValue)->field("{$aliasValue}.*");
        // join条件
        if (!empty($join)) : foreach ($join as $item):
            $model->join($item[0], "{$item[0]}.{$item[1]}={$aliasValue}."
                . (isset($item[2]) ? $item[2] : $item[1]));
        endforeach; endif;
        return $model;
    }

    /**
     * 批量更新数据(支持带where条件)
     * @param array $data [0 => ['data'=>[], 'where'=>[]]]
     * @return \think\Collection
     */
    public function updateAll($data)
    {
        return $this->transaction(function () use ($data) {
            $result = [];
            foreach ($data as $key => $item) {
                $result[$key] = self::update($item['data'], $item['where']);
            }
            return $this->toCollection($result);
        });
    }

}
