<?php

namespace app\common\library;

use Exception;

/**
 * RedisKey.php
 * @copyright           air-plus
 * @license             https://open.air-plus.com
 * @lastmodify          2022-02-04
 * */
class RedisKey
{
    /**
     * project name
     */
    const PROJECT_NAME_PREFIX = "airplus_xelectric_";

    /**
     * hash keys
     */
    const AIRPLUS_HASH_COMPANY_INFO = self::PROJECT_NAME_PREFIX . "hash_company_info";

    const AIRPLUS_HASH_COMPANY_FIELD_MAPPING_COMPANY_ID = self::PROJECT_NAME_PREFIX . "hash_company_field_mapping_company_id";

    const AIRPLUS_HASH_WXAPP_INFO = self::PROJECT_NAME_PREFIX . "hash_wxapp_info";

    const AIRPLUS_HASH_WXAPP_FIELD_MAPPING_WXAPP_ID = self::PROJECT_NAME_PREFIX . "hash_company_field_mapping_company_id";

    const AIRPLUS_HASH_USERS_INFO = self::PROJECT_NAME_PREFIX . "hash_users_info";

    const AIRPLUS_MONITOR_ALARM_CACHE = self::PROJECT_NAME_PREFIX . "monitor_alarm_cache";
}
