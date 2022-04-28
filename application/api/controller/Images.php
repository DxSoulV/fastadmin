<?php

namespace app\api\controller;

use app\common\controller\Api;
use app\common\exception\UploadException;
use app\common\library\Auth;
use app\common\library\Upload;
use app\common\model\Area;
use app\common\model\Attachment;
use app\common\model\Version;
use fast\Random;
use think\Config;
use think\File;
use think\Hook;

/**
 * 图像接口
 */
class Images extends Api
{
    protected $noNeedLogin = '*';
    protected $noNeedRight = '*';

    /**
     * 上传文件
     * @ApiMethod (POST)
     * @param File $file 文件流
     */
    public function upload()
    {
        Config::set('default_return_type', 'json');
        //必须设定cdnurl为空,否则cdnurl函数计算错误
        Config::set('upload.cdnurl', '');
        // 设置save key
        $appId = request()->post('app_id');
        if(empty($appId)) {
            $this->error("app_id参数错误");
        }
        $saveKey = "/uploads/images/{$appId}/{year}{mon}{day}/{filename}{.suffix}";
        //默认普通上传文件
        $url = "";
        $file = $this->request->file('file');
        try {
            $upload = new Upload($file);
            $url = $upload->uploadWithoutAttachment($upload->getSavekey($saveKey));
        } catch (UploadException $e) {
            $this->error($e->getMessage());
        }
        $this->success(__('Uploaded successful'), ['url' => $url]);
    }

}
