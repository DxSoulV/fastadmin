<?php
namespace app\api\middleware;

/**
 * 响应字段 snake_case → camelCase 递归转换中间件
 * 依据 spec2.md 第十一章 11.3 节：
 * - 数据库字段保持 snake_case，API JSON 字段统一 camelCase
 * - 通过全局中间件统一处理，无需在每个 Model 中重写 getter/toArray
 * - 重要：保留 sub_code 字段名不变（spec2.md 第二章要求 JSON 字段名为 sub_code）
 */
class SnakeToCamel
{
    public function handle($request, \Closure $next)
    {
        $response = $next($request);
        $data = json_decode($response->getContent(), true);
        if (is_array($data)) {
            $data = $this->convertKeys($data);
            return $response->content(json_encode($data, JSON_UNESCAPED_UNICODE));
        }
        return $response;
    }

    /**
     * 递归转换 key（snake_case → camelCase）
     * 重要：保留 sub_code 字段名不变（spec2.md 第二章要求 JSON 字段名为 sub_code）
     */
    private function convertKeys($arr)
    {
        $result = [];
        foreach ($arr as $key => $value) {
            // 保留 sub_code 字段名不变
            if ($key === 'sub_code') {
                $camelKey = 'sub_code';
            } else {
                $camelKey = preg_replace_callback('/_([a-z])/', function ($m) {
                    return strtoupper($m[1]);
                }, $key);
            }
            $result[$camelKey] = is_array($value) ? $this->convertKeys($value) : $value;
        }
        return $result;
    }
}
