<?php 
/**
 * This file is part of workerman.
 *
 * Licensed under The MIT License
 * For full copyright and license information, please see the MIT-LICENSE.txt
 * Redistributions of files must retain the above copyright notice.
 *
 * @author walkor<walkor@workerman.net>
 * @copyright walkor<walkor@workerman.net>
 * @link http://www.workerman.net/
 * @license http://www.opensource.org/licenses/mit-license.php MIT License
 */
use \Workerman\Worker;
use \Workerman\WebServer;
use \GatewayWorker\Gateway;
use \GatewayWorker\BusinessWorker;
use \Workerman\Autoloader;

// 自动加载类
require_once __DIR__ . '/../../vendor/autoload.php';

$logfile = '/gatewayworker_'.date("Ymd").'.log';
//$logpath = '/tmp/workerman';
$logpath = '/www/wwwroot/openplatform/public/';
if(!is_dir($logpath)) mkdir($logpath, 0777, true);
Worker::$stdoutFile = $logpath.$logfile;

// ##########租客端Server协议 开始##########
// 新增8283端口，开启JsonNL协议
$gateway_text = new Gateway("JsonNL://0.0.0.0:8283");
// 进程名称，主要是status时方便识别
$gateway_text->name = 'ThreadClientGateway';
// 开启多少text协议的gateway进程
$gateway_text->count = 1;
// 本机ip（分布式部署时需要设置成内网ip）
$gateway_text->lanIp = '127.0.0.1';
// 设置服务注册地址(注意：这个地址是start_register.php中监听的地址)
$gateway_text->registerAddress = '127.0.0.1:1238';
// gateway内部通讯起始端口，起始端口不要重复
$gateway_text->startPort = 2500;
// 也可以设置心跳，这里省略
// ##########租客端Server协议 结束##########


// ##########速锐得盒子协议 开始##########
// 新增8284端口，开启Text文本协议
$gateway_text = new Gateway("ThreadProtocal://0.0.0.0:8284");
// 进程名称，主要是status时方便识别
$gateway_text->name = 'ThreadDevGateway';
// 开启多少text协议的gateway进程
$gateway_text->count = 1;
// 本机ip（分布式部署时需要设置成内网ip）
$gateway_text->lanIp = '127.0.0.1';
// 设置服务注册地址(注意：这个地址是start_register.php中监听的地址)
$gateway_text->registerAddress = '127.0.0.1:1238';
// gateway内部通讯起始端口，起始端口不要重复
$gateway_text->startPort = 2600;
// 也可以设置心跳，这里省略
// ##########速锐得盒子协议结束##########


// ##########租客端Server协议 开始##########
// 新增8286端口，开启JsonNL协议
$gateway_text = new Gateway("JsonNL://0.0.0.0:8286");
// 进程名称，主要是status时方便识别
$gateway_text->name = 'LingHangClientGateway';
// 开启多少text协议的gateway进程
$gateway_text->count = 1;
// 本机ip（分布式部署时需要设置成内网ip）
$gateway_text->lanIp = '127.0.0.1';
// 设置服务注册地址(注意：这个地址是start_register.php中监听的地址)
$gateway_text->registerAddress = '127.0.0.1:1238';
// gateway内部通讯起始端口，起始端口不要重复
$gateway_text->startPort = 2700;
// 也可以设置心跳，这里省略
// ##########租客端Server协议 结束##########


// ##########Airplus盒子协议 开始##########
// 新增8287端口，开启Airplus协议
$gateway_text = new Gateway("AirProtocal://0.0.0.0:8287");
// 进程名称，主要是status时方便识别
$gateway_text->name = 'LingHangDevGateway';
// 开启多少text协议的gateway进程
$gateway_text->count = 1;
// 本机ip（分布式部署时需要设置成内网ip）
$gateway_text->lanIp = '127.0.0.1';
// 设置服务注册地址(注意：这个地址是start_register.php中监听的地址)
$gateway_text->registerAddress = '127.0.0.1:1238';
// gateway内部通讯起始端口，起始端口不要重复
$gateway_text->startPort = 2800;
// 也可以设置心跳，这里省略
// ##########Airplus盒子协议##########


// ##########LingHang-Car-APP协议开始##########
// 新增8286端口，开启JsonNL协议
$gateway_text = new Gateway("JsonNL://0.0.0.0:8288");
// 进程名称，主要是status时方便识别
$gateway_text->name = 'LingHangCarAPPGateway';
// 开启多少text协议的gateway进程
$gateway_text->count = 1;
// 本机ip（分布式部署时需要设置成内网ip）
$gateway_text->lanIp = '127.0.0.1';
// 设置服务注册地址(注意：这个地址是start_register.php中监听的地址)
$gateway_text->registerAddress = '127.0.0.1:1238';
// gateway内部通讯起始端口，起始端口不要重复
$gateway_text->startPort = 2900;
// 也可以设置心跳，这里省略
// ##########LingHang-Car-APP协议结束##########

// ##########LingHang-Car-Box协议开始##########
// 新增8289端口，开启Airplus协议
$gateway_text = new Gateway("AirProtocal://0.0.0.0:8289");
// 进程名称，主要是status时方便识别
$gateway_text->name = 'LingHangCarBoxGateway';
// 开启多少text协议的gateway进程
$gateway_text->count = 1;
// 本机ip（分布式部署时需要设置成内网ip）
$gateway_text->lanIp = '127.0.0.1';
// 设置服务注册地址(注意：这个地址是start_register.php中监听的地址)
$gateway_text->registerAddress = '127.0.0.1:1238';
// gateway内部通讯起始端口，起始端口不要重复
$gateway_text->startPort = 3000;
// 也可以设置心跳，这里省略
// ##########LingHang-Car-Box协议结束##########


// 心跳间隔
//$gateway->pingInterval = 10;
// 心跳数据
//$gateway->pingData = '{"type":"ping"}';

/* 
// 当客户端连接上来时，设置连接的onWebSocketConnect，即在websocket握手时的回调
$gateway->onConnect = function($connection)
{
    $connection->onWebSocketConnect = function($connection , $http_header)
    {
        // 可以在这里判断连接来源是否合法，不合法就关掉连接
        // $_SERVER['HTTP_ORIGIN']标识来自哪个站点的页面发起的websocket链接
        if($_SERVER['HTTP_ORIGIN'] != 'http://kedou.workerman.net')
        {
            $connection->close();
        }
        // onWebSocketConnect 里面$_GET $_SERVER是可用的
        // var_dump($_GET, $_SERVER);
    };
}; 
*/

// 如果不是在根目录启动，则运行runAll方法
if(!defined('GLOBAL_START'))
{
    Worker::runAll();
}

