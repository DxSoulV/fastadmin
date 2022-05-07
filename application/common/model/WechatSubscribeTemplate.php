<?php

namespace app\common\model;

/**
 * 微信订阅消息模型
 * Class WechatSubscribeTemplate
 * @package app\common\model
 */
class WechatSubscribeTemplate extends BaseModel
{
    // 自动写入时间戳字段
    protected $autoWriteTimestamp = 'int';
    // 日期格式
    protected $dateFormat = 'Y-m-d H:i:s';
    // 定义时间戳字段名
    protected $createTime = 'createtime';
    protected $updateTime = 'updatetime';
    // 表
    protected $name = 'wx_subscribetmpl';
}