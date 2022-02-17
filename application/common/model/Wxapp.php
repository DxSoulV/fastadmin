<?php

namespace app\common\model;

use app\common\exception\BaseException;
use app\common\library\RedisKey;
use think\Cache;
use think\Db;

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
    public static function detail($id = null)
    {
        return self::detail($id);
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
        if (!$data = Redis::hGet(RedisKey::AIRPLUS_HASH_WXAPP_INFO, $id)) {
            $data = self::detail($id);
            if (empty($data)) throw new BaseException(['msg' => '未找到当前小程序信息']);
            Redis::hSet(RedisKey::AIRPLUS_HASH_WXAPP_INFO, $id, $data);
        }
        return $data;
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
        var_dump($where);
        if (empty($where)) {
            throw new BaseException(['msg' => '小程序Id Mapping条件为空']);
        }
        if (count($where) > 0) {
            throw new BaseException(['msg' => '小程序Id Mapping条件超限']);
        }
        $mapping_key = array_values($where)[0];
        if (!$id = Redis::hGet(RedisKey::AIRPLUS_HASH_WXAPP_FIELD_MAPPING_WXAPP_ID, $mapping_key)) {
            $data = self::get($where);
            if (empty($data)) throw new BaseException(['msg' => '未找到企业信息']);
            $id = $data['id'];
            Redis::hSet(RedisKey::AIRPLUS_HASH_WXAPP_INFO, $id, $data);
            Redis::hSet(RedisKey::AIRPLUS_HASH_WXAPP_FIELD_MAPPING_WXAPP_ID, $mapping_key, $id);
        }
        return $id;
    }


}
