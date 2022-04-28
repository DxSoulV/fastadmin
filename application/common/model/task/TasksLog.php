<?php

namespace app\common\model\task;

use app\common\model\BaseModel;

/**
 * 施工任务模型
 * Class TasksLog
 * @package app\common\model\task
 */
class TasksLog extends BaseModel
{
    // 自动写入时间戳字段
    protected $autoWriteTimestamp = 'int';
    // 定义时间戳字段名
    protected $createTime = 'createtime';
    protected $updateTime = false;
    // 数据表
    protected $name = 'community_task_log';

    /**
     * 新增记录
     * @param $data
     */
    public static function add($data)
    {
        $static = new static;
        $static->save(array_merge(['company_id' => $static::$company_id], $data));
    }

    /**
     * 新增记录 (批量)
     * @param $saveData
     * @return array|false
     * @throws \Exception
     */
    public function onBatchAdd($saveData)
    {
        return $this->isUpdate(false)->saveAll($saveData);
    }

}