<?php

namespace app\api\controller\qrcode\lidingtong;

use app\common\controller\Api;

/**
 * 微信小程序普通二维码
 * Class Goods
 * @package app\api\controller\qrcode\lidingtong
 */
class Scan extends Api
{
    /**
     * 小区设备扫码
     * @return void
     */
    public function scan()
    {
        $request_uri = explode("/", $_SERVER['REQUEST_URI']);
        $filename = $request_uri[count($request_uri) - 1];
        $filepath = $_SERVER['DOCUMENT_ROOT'] . "/";
        $file = $filepath . $filename;
        //检测文件是否存在
        if(!file_exists($file)){
            echo "文件不存在！";
        } else {
            $fp = fopen($file,'r');                 //只读方式打开
            $filesize = filesize($file);                  //文件大小
            //返回的文件(流形式)
            header("Content-type: application/octet-stream");        //按照字节大小返回
            header("Accept-Ranges: bytes");        //返回文件大小
            header("Accept-Length: $filesize");        //这里客户端的弹出对话框，对应的文件名
            header("Content-Disposition: attachment; filename=".$filename);        //================重点====================
            echo fread($fp, $filesize);
            fclose($fp);
            exit();
        }
    }
}