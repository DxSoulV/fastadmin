<?php

namespace app\common\model;

use app\common\exception\BaseException;
use app\common\library\RedisKey;

/**
 * 微信小程序模型
 * Class Wxapp
 * @package app\common\model
 */
class Wxapp extends BaseModel
{
    protected $name = 'wxapp';

    /**
     * 获取小程序信息
     * @param null $id
     * @return static|null
     * @throws \think\exception\DbException
     */
    public static function detail($where, $with = [])
    {
        $filter = [];
        if (is_array($where)) {
            $filter = array_merge($filter, $where);
        } else {
            $filter['id'] = (int)$where;
        }
        $detail = static::get($filter, $with);
        return $detail;
    }

    /**
     * 从缓存中获取小程序信息
     * @param null $id
     * @return mixed|null|static
     * @throws BaseException
     * @throws \think\exception\DbException
     */
    public static function getWxappCache($id = null)
    {
        if (is_null($id)) {
            throw new BaseException(['msg' => 'id不可为空']);
        }
        if (!$cache = self::$redis->hGet(RedisKey::AIRPLUS_HASH_WXAPP_INFO, $id)) {
            $data = self::detail($id);
            if (empty($data)) throw new BaseException(['msg' => '未找到当前小程序信息']);
            $array = $data->getData();
            self::$redis->hSet(RedisKey::AIRPLUS_HASH_WXAPP_INFO, $id, json_encode($array, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));
        } else {
            $array = json_decode($cache, true);
        }
        return $array;
    }

    public static function removeWxappCache($id)
    {
        self::$redis->hDel(RedisKey::AIRPLUS_HASH_WXAPP_INFO, $id);
    }

    /**
     * 根据小程序表其他字段获取小程序表Id
     * @param array
     * @return mixed|null|static
     * @throws BaseException
     * @throws \think\exception\DbException
     */
    public static function getMappingWxappId($where = [])
    {
        if (empty($where)) {
            throw new BaseException(['msg' => '小程序Id Mapping条件为空']);
        }
        if (count($where) > 1) {
            throw new BaseException(['msg' => '小程序Id Mapping条件超限']);
        }
        // 初始化redis - 解决notify调用时redis没有初始化
        self::redis_init();
        // 逻辑处理
        $mapping_key = array_keys($where)[0] . "_" . array_values($where)[0];
        if (!$id = self::$redis->hGet(RedisKey::AIRPLUS_HASH_WXAPP_FIELD_MAPPING_WXAPP_ID, $mapping_key)) {
            $data = self::detail($where);
            if (empty($data)) throw new BaseException(['msg' => '未找到小程序信息']);
            $id = $data['id'];
            self::$redis->hSet(RedisKey::AIRPLUS_HASH_WXAPP_INFO, $id, json_encode($data->getData(), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
            self::$redis->hSet(RedisKey::AIRPLUS_HASH_WXAPP_FIELD_MAPPING_WXAPP_ID, $mapping_key, $id);
        }
        return $id;
    }

}
