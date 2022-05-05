<?php

namespace app\common\service\qrcode;

use app\common\library\Qrcode;
use app\common\model\Company;

class ChargeDevice extends Base
{
    private $company = null;

    private $type = "master";
    /**
     * 构造方法
     * Base constructor.
     */
    public function __construct($company_id)
    {
        $this->company = Company::detail($company_id);
    }

    /**
     * 生成二维码
     * @param $device
     * @return string
     * @throws \app\common\exception\BaseException
     * @throws \think\exception\DbException
     */
    public function generateQrcode($device, $slave = false)
    {
        $param = [];
        // 设置logo
        if(!empty($this->company['logo_image'])) $param['logopath'] = ROOT_PATH . 'public' . $this->company['logo_image'];
        // 设置type及code
        if($slave) {
            $code = $device['slave_qrcode_str'];
            // 设置二维码尺寸 - todo 主从模式
        } else {
            $code = $device['master_qrcode_str'];
            // 设置二维码尺寸
            if($device['device_mode'] == 10) {
                $param['size'] = 270;
            } else {
                // 设置二维码尺寸 - todo 主从模式
            }
        }
        $content = $this->getQrcodeContent($this->company['clientId'], $code);
        // 初始化二维码类
        $Qrcode = new Qrcode($param);
        // 生成二维码
        $filename = $device['serial_no'];
        $qrcode = $Qrcode->getQrcode($content, $filename);
        // 保存二维码
        return $this->saveQrcode($device['company_id'], $filename, $qrcode);
    }

    /**
     * 拼接海报图
     * @param $backdrop
     * @param $goodsUrl
     * @param $qrcode
     * @return string
     * @throws \Exception
     */
    private function getQrcodeContent_old($clientId, $type, $code)
    {
        return base_domain() . "api/qrcode." . $clientId . ".scan/scan/type=" . $type . "&code=" . $code;
    }

    /**
     * 获取二维码内容
     * @param $clientId
     * @param $code
     * @return string
     * @throws \Exception
     */
    private function getQrcodeContent($clientId, $code)
    {
        return base_domain() . "scan/?id=" . $clientId . "&dev=charge&code=" . $code;
    }
}