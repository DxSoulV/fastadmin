<?php

namespace app\api\controller\community\charge;

use app\common\controller\Api;

/**
 * 小区-设备管理
 * Class Goods
 * @package app\api\controller\sharp
 */
class Device extends Api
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
            $fp=fopen($file,'r');//只读方式打开
            $filesize=filesize($file);//文件大小
            //返回的文件(流形式)
            header("Content-type: application/octet-stream");        //按照字节大小返回
            header("Accept-Ranges: bytes");        //返回文件大小
            header("Accept-Length: $filesize");        //这里客户端的弹出对话框，对应的文件名
            header("Content-Disposition: attachment; filename=".$filename);        //================重点====================
            ob_clean();
            flush();
            //=================重点===================
            //设置分流
            $buffer=1024;        //来个文件字节计数器
            $count=0;
            while(!feof($fp) && ($filesize-$count>0)) {
                $data=fread($fp,$buffer);
                $count+=$data;//计数
                echo $data;//传数据给浏览器端
            }
            fclose($fp);
        }
    }

    /**
     * 获取设备详情
     * @param $active_time_id
     * @param $sharp_goods_id
     * @return array
     * @throws \think\exception\DbException
     */
    public function detail($active_time_id, $sharp_goods_id)
    {
        // 获取秒杀活动商品详情
        $service = new ActiveService;
        $data = $service->getyActiveGoodsDetail($active_time_id, $sharp_goods_id);
        if ($data === false) {
            return $this->renderError($service->getError());
        }
        return $this->renderSuccess($data);
    }

}