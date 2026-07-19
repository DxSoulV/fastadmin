<?php

namespace app\common\model;

use think\Model;

/**
 * 前台用户操作日志模型
 * 表 fa_operation_log，记录用户在前台的关键操作（登录、设备绑定/解绑、基站增删改、记录删除等）
 * 用于审计与问题排查
 */
class OperationLog extends Model
{

    // 表名（fa_ 前缀由 FastAdmin 自动添加）
    protected $name = 'operation_log';
    // 开启自动写入时间戳字段
    protected $autoWriteTimestamp = 'int';
    // 定义时间戳字段名（仅 createtime，无 updatetime）
    protected $createTime = 'createtime';
    protected $updateTime = '';

    // 字段类型转换
    protected $type = [
        'user_id'   => 'integer',
        'target_id' => 'integer',
    ];
}
