<?php

namespace app\common\model\admin;

use app\common\model\BaseModel;
use app\common\enum\balanceLog\Scene as SceneEnum;

/**
 * 管理用户余额变动明细模型
 * Class BalanceLog
 * @package app\common\model\admin
 */
class BalanceLog extends BaseModel
{
    // 自动写入时间戳字段
    protected $autoWriteTimestamp = 'int';
    // 定义时间戳字段名
    protected $createTime = 'createtime';
    protected $updateTime = false;
    // 表
    protected $name = 'admin_balance_log';

    /**
     * 获取当前模型属性
     * @return array
     */
    public static function getAttributes()
    {
        return [
            // 充值方式
            'scene' => SceneEnum::data(),
        ];
    }

    /**
     * 关联会员记录表
     * @return \think\model\relation\BelongsTo
     */
    public function user()
    {
        $module = self::getCalledModule() ?: 'common';
        return $this->belongsTo("app\\{$module}\\model\\User");
    }

    /**
     * 余额变动场景
     * @param $value
     * @return array
     */
    public function getSceneAttr($value)
    {
        return ['text' => SceneEnum::data()[$value]['name'], 'value' => $value];
    }

    /**
     * 新增记录
     * @param $scene
     * @param $data
     * @param $describeParam
     */
    public static function add($scene, $data, $describeParam)
    {
        $model = new static;
        $model->save(array_merge([
            'scene' => $scene,
            'describe' => vsprintf(SceneEnum::data()[$scene]['describe'], $describeParam),
            'wxapp_id' => $model::$wxapp_id
        ], $data));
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