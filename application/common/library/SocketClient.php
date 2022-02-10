<?php

namespace app\common\library;

/**
 * Carinnerctrl.php
 * @copyright           airplus
 * @license             http://www.airplus.com
 * @lastmodify          2016-7-27
 * */
class SocketClient
{
    /**
     * socket instance
     * @var string
     */
    protected static $instances = [];

    protected $config = [
        'connUrl' => "tcp://127.0.0.1:8288"
    ];
    protected $options = [];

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
     *
     * @param array $options 参数
     * @return Auth
     */
    public static function instance(array $options = [])
    {
        if (is_null(self::$instance)) {
            self::$instance = new static($options);
        }

        return self::$instance;
    }

    /**
     * the method for calling box
     * @param string $cmd
     * @param string $dev_id
     * @return boolean|Ambigous <multitype:string , mixed>
     */
    public static function boxcall(string $cmd, string $dev_id, $content="", $only_send=false)
    {
        $connection = null;
        $req['command'] = $cmd;
        $req['serialNo'] = $dev_id;
        if(!empty($content)) $req['content'] = $content;
        if(self::sendData($connection, $req)===false) {
            return BikeUtil::format_return_array(BikeConstant::Interface_Error_Code, "设备指令发送失败");
        }
        if($only_send) {
            return BikeUtil::format_return_array(BikeConstant::Interface_Pass_Code, "设备指令已下发");
        } else {
            return self::recvData($connection);
        }
    }

    /**
     * the method for calling box - only send without recv
     * @param string $cmd
     * @param string $dev_id
     * @return boolean|Ambigous <multitype:string , mixed>
     */
    private static function boxcall_onlysend($cmd, $dev_id, $content= "")
    {
        $connection = null;
        $req['command'] = $cmd;
        $req['serialNo'] = $dev_id;
        if(!empty($content)) $req['content'] = $content;
        if(self::sendData($connection, $req)===false) {
            return BikeUtil::format_return_array(BikeConstant::Interface_Error_Code, "设备指令发送失败");
        }
        return null;
    }
    
    /**
     * 打开到服务端的连接
     * @return void
     */
    private static function openConnection() {
        $address = BikeConstant::LH_CAR_APP_SOCKET_CONN_ADDR_PORT;
        $connection = stream_socket_client($address, $err_no, $err_msg);
        if(!$connection) return false;
        stream_set_blocking($connection, true);
        stream_set_timeout($connection, BikeConstant::SOCKET_CONN_TIMEOUT);
        return $connection;
    }
    
    /**
     * 关闭到服务端的连接
     * @return void
     */
    private static function closeConnection($connection)
    {
        fclose($connection);
    }
    
    /**
     * 发送数据给box服务端
     * @param string $method
     * @param array $arguments
     */
    private static function sendData(&$connection, $array)
    {
        $connection = self::openConnection();
        if($connection===false) {
            return false;
        } else {
            $data = json_encode($array)."\n";
            if(fwrite($connection, $data) !== strlen($data))
            {
                return false;
            }
        }
        return true;
    }
    
    /**
     * 从box服务端接收数据
     * @throws Exception
     */
    private static function recvData($connection)
    {
        if($connection===false) {
            return BikeUtil::format_return_array(BikeConstant::Interface_Error_Code, "连接控制服务器失败");
        } else {
            $ret = fgets($connection);
            if(!$ret)
            {
                self::closeConnection($connection);
                return BikeUtil::format_return_array(BikeConstant::Interface_Error_Code, "控制指令数据接收失败");
            }
            self::closeConnection($connection);
            //return json_decode(trim($ret), true);
            return trim($ret);
        }
    }
}
