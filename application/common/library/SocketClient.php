<?php

namespace app\common\library;

use Exception;
use app\common\library\JsonProtocol;

/**
 * SocketClient.php
 * @copyright           air-plus
 * @license             https://open.air-plus.com
 * @lastmodify          2022-02-04
 * */
class SocketClient
{
    /**
     * 发送数据和接收数据的超时时间  单位S
     * @var integer
     */
    const TIME_OUT = 5;

    /**
     * socket instance
     * @var string
     */
    protected static $instances = [];

    /**
     * 服务端地址
     * @var array
     */
    protected static $addressArray = [];

    /**
     * 到服务端的socket连接
     * @var resource
     */
    protected  $connection = null;

    /**
     * 实例的服务名
     * @var string
     */
    protected $serviceName = '';

    /**
     * 设置/获取服务端地址
     * @param array $address_array
     */
    public static function config(array $address_array = [])
    {
        if(!empty($address_array))
        {
            self::$addressArray = $address_array;
        }
        return self::$addressArray;
    }

    /**
     * 获取一个实例
     * @param string $service_name
     * @return instance of SocketClient
     */
    public static function instance($service_name)
    {
        if(!isset(self::$instances[$service_name]))
        {
            self::$instances[$service_name] = new self($service_name);
        }
        return self::$instances[$service_name];
    }

    /**
     * 构造函数
     * @param string $service_name
     */
    protected function __construct($service_name)
    {
        $this->serviceName = $service_name;
    }

    /**
     * @param $arguments
     * @return mixed|void
     * @throws \Exception
     */
    public function boxcall($arguments)
    {
        if(key_exists('send_only', $arguments) && $arguments['send_only']) {
            unset($arguments['send_only']);
            $this->sendData($arguments);
        } else {
            $this->sendData($arguments);
            return $this->recvData();
        }
    }

    /**
     * 发送数据给Box Server
     * @param string $method
     * @param array $arguments
     * @throws \Exception
     */
    protected function sendData($arguments)
    {
        $this->openConnection();
        $bin_data = JsonProtocol::encode($arguments);
        if(fwrite($this->connection, $bin_data) !== strlen($bin_data))
        {
            throw new \Exception('Can not send data');
        }
        return true;
    }
    
    /**
     * 从box服务端接收数据
     * @throws Exception
     */
    protected function recvData()
    {
        $ret = fgets($this->connection);
        $this->closeConnection();
        if(!$ret)
        {
            throw new Exception("接收数据超时");
        }
        return JsonProtocol::decode($ret);
    }

    /**
     * 打开到服务端的连接
     * @return void
     */
    protected function openConnection()
    {
        $address = self::$addressArray[array_rand(self::$addressArray)];
        $this->connection = stream_socket_client($address, $err_no, $err_msg);
        if(!$this->connection)
        {
            throw new Exception("can not connect to $address , $err_no:$err_msg");
        }
        stream_set_blocking($this->connection, true);
        stream_set_timeout($this->connection, self::TIME_OUT);
    }

    /**
     * 关闭到服务端的连接
     * @return void
     */
    protected function closeConnection()
    {
        fclose($this->connection);
        $this->connection = null;
    }
}
