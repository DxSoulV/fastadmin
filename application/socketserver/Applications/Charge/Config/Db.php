<?php
namespace Config;
/**
 * mysql配置
 * @author walkor
 */
class Db
{
    /**
     * 数据库的一个实例配置，则使用时像下面这样使用
     * $user_array = Db::instance('db1')->select('name,age')->from('users')->where('age>12')->query();
     * 等价于
     * $user_array = Db::instance('db1')->query('SELECT `name`,`age` FROM `users` WHERE `age`>12');
     *
     * @var array
     */
    public static $airplus_mysql = array(
        'host'  =>  '127.0.0.1',
        'port'    => 3306,
        'user'    => 'openplatform',
        'password' => 'hlg121129,./',
        'dbname'  => 'openplatform',
        'charset'    => 'utf8',
    );
    
    /**
     * redis一个实例配置，则使用时像下面这样使用
     * 
     *
     * @var array
     */
    public static $airplus_redis = array(
        'host'  =>  '127.0.0.1',
        'port'    => 6379,
        'timeout'    => 0,
    );

    /**
     * 数据库的一个实例配置，则使用时像下面这样使用
     * $user_array = Db::instance('db1')->select('name,age')->from('users')->where('age>12')->query();
     * 等价于
     * $user_array = Db::instance('db1')->query('SELECT `name`,`age` FROM `users` WHERE `age`>12');
     *
     * @var array
     */
    public static $lhcar_mysql = array(
        'host'  =>  '127.0.0.1',
        'port'    => 3306,
        'user'    => 'openplatform',
        'password' => 'hlg121129,./',
        'dbname'  => 'openplatform',
        'charset'    => 'utf8',
    );

    /**
     * redis一个实例配置，则使用时像下面这样使用
     *
     *
     * @var array
     */
    public static $lhcar_redis = array(
        'host'  =>  '127.0.0.1',
        'port'    => 6379,
        'timeout'    => 0,
    );
    
    public static $cobike_mysql = array(
    		'host'  =>  '127.0.0.1',
    		'port'    => 3306,
    		'user'    => 'root',
    		'password' => 'hlg121129',
    		'dbname'  => 'cobike',
    		'charset'    => 'utf8',
    );
    
    public static $airbike_mysql = array(
    		'host'  =>  '127.0.0.1',
    		'port'    => 3306,
    		'user'    => 'root',
    		'password' => 'hlg121129,./',
    		'dbname'  => 'openplatform',
    		'charset'    => 'utf8',
    );
    
    /**
     * redis一个实例配置，则使用时像下面这样使用
     *
     *
     * @var array
    */
    public static $cobike_redis = array(
    		'host'  =>  '127.0.0.1',
    		'port'    => 6379,
    		'timeout'    => 0,
    );
}