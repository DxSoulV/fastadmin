<?php

namespace app\common\library;

use app\common\exception\BaseException;

/**
 * 二维码
 * Class Qrcode
 * @package app\common\library\wechat
 */
class Qrcode
{
    private $logopath = "";

    private $logo = 0;

    private $size = 300;

    private $logosize = 50;

    private $padding = 10;

    private $lablefontsize = 16;

    private $errorcorrection = "quartile";

    /**
     * 构造函数
     * WxBase constructor.
     * @param $appId
     * @param $appSecret
     */
    public function __construct($param)
    {
        if(key_exists("logopath", $param) && !empty("logopath")) {
            $this->logo = 1;
            $this->logopath = urlencode($param['logopath']);
        }
        if(key_exists("size", $param)) {
            $percent = $param['size'] / $this->size;
            $this->padding = ceil($percent * $this->padding);
            $this->logosize = floor($percent * $this->logosize);
            $this->lablefontsize = floor($percent * $this->lablefontsize);
            $this->size = $param['size'];
        }
        if(key_exists("errorcorrection", $param)) $this->errorcorrection = $param['errorcorrection'];
    }

    /**
     * 获取二维码
     * @param $content
     * @param $label
     * @return false|string
     */
    public function getQrcode($content, $label = "")
    {
        $content = urlencode($content);
        if(!empty($label)) $label = urlencode($label);
        $foreground = urlencode("#000000");
        $background = urlencode("#ffffff");
        $filename = base_domain() . "qrcode/build?text={$content}&label={$label}&labelalignment=center&logo={$this->logo}&logopath={$this->logopath}&logosize={$this->logosize}&foreground={$foreground}&background={$background}&size={$this->size}&padding={$this->padding}&labelfontsize={$this->lablefontsize}&errorcorrection={$this->errorcorrection}";
        return $filename;
        return file_get_contents($filename, false, stream_context_create([
            "ssl" => [
                "verify_peer" => false,
                "verify_peer_name" => false
            ]
        ]));
    }

}