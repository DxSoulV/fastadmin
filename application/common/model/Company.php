<?php

namespace app\common\model;

use app\common\exception\BaseException;
use app\common\library\RedisKey;
use Redis;

/**
 * 企业模型
 * Class Company
 * @package app\common\model
 */
class Company extends BaseModel
{
    protected $name = 'company';

    /**
     * 获取企业信息
     * @param null $company_id
     * @return static|null
     * @throws \think\exception\DbException
     */
    public static function detail($company_id = null)
    {
        return self::get($company_id ?: []);
    }

    /**
     * 从缓存中获取企业信息
     * @param null $company_id
     * @return mixed|null|static
     * @throws BaseException
     * @throws \think\exception\DbException
     */
    public static function getCompanyCache($company_id = null)
    {
        if (is_null($company_id)) {
            throw new BaseException(['msg' => 'id不可为空']);
        }
        if (!$data = self::$redis->hGet(RedisKey::AIRPLUS_HASH_COMPANY_INFO, $company_id)) {
            $data = self::detail($company_id);
            if (empty($data)) throw new BaseException(['msg' => '未找到当前企业信息']);
            self::$redis->hSet(RedisKey::AIRPLUS_HASH_COMPANY_INFO, $company_id, $data);
        }
        return $data;
    }

    /**
     * 根据企业表其他字段获取企业Id
     * @param array
     * @return mixed|null|static
     * @throws BaseException
     * @throws \think\exception\DbException
     */
    public static function getMappingCompanyId($where = [])
    {
        if (empty($where)) {
            throw new BaseException(['msg' => '企业Id Mapping条件为空']);
        }
        if (count($where) > 1) {
            throw new BaseException(['msg' => '企业Id Mapping条件超限']);
        }
        $mapping_key = array_values($where)[0];
        if (!$company_id = self::$redis->hGet(RedisKey::AIRPLUS_HASH_COMPANY_FIELD_MAPPING_COMPANY_ID, $mapping_key)) {
            $data = self::get($where);
            if (empty($data)) throw new BaseException(['msg' => '未找到企业信息']);
            $company_id = $data['id'];
            self::$redis->hSet(RedisKey::AIRPLUS_HASH_COMPANY_INFO, $company_id, $data);
            self::$redis->hSet(RedisKey::AIRPLUS_HASH_COMPANY_FIELD_MAPPING_COMPANY_ID, $mapping_key, $company_id);
        }
        return $company_id;
    }

}
