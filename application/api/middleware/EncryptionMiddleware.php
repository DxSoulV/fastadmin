<?php
namespace app\api\middleware;

use app\common\library\ApiResponse;
use think\Cache;
use think\Config;

/**
 * RSA + AES 混合加密中间件
 * 依据 spec2.md 第八章 8.1 节：
 * - 白名单接口明文传输（公钥获取、登录、注册、刷新token、大文件上传/下载）
 * - 非白名单接口请求体必须加密（RSA-2048 + AES-128-CBC 混合加密）
 * - timestamp ±300 秒防重放，超出返回 sub_code=1024
 * - nonce Redis 防重放（key: nonce:{nonce}，TTL=600），重复返回 1025
 * - 解密失败返回 sub_code=1005
 * - 响应体 AES 加密 + RSA-SHA256 签名
 */
class EncryptionMiddleware
{
    public function handle($request, \Closure $next)
    {
        $path = $request->path();
        // 白名单接口直接放行（明文传输），白名单来源于配置 encryption.whitelist
        $whitelist = Config::get('encryption.whitelist', []);
        if (in_array($path, $whitelist)) {
            return $next($request);
        }

        // 显式初始化加密相关变量，避免后续分支报未定义错误
        $aesKey = null;
        $iv = null;
        $shouldEncryptResponse = false;

        // 1. 解密请求体
        $body = json_decode($request->getContent(), true);
        if (isset($body['enc_key']) && isset($body['enc_data'])) {
            // 1.1 校验 timestamp
            if (!isset($body['timestamp']) || !is_numeric($body['timestamp'])) {
                return ApiResponse::error(1002, '参数非法：timestamp 缺失', null, 400);
            }
            $clientTs = (int)$body['timestamp'];
            $serverTs = time();
            $tolerance = Config::get('encryption.timestamp_tolerance', 300);
            if (abs($serverTs - $clientTs) > $tolerance) {
                return ApiResponse::error(1024, '请求已过期，请检查设备时间', null, 401);
            }

            // 1.2 校验 nonce 防重放
            if (!isset($body['nonce']) || strlen($body['nonce']) < 8) {
                return ApiResponse::error(1002, '参数非法：nonce 缺失', null, 400);
            }
            $nonceKey = 'nonce:' . $body['nonce'];
            if (Cache::store('redis')->has($nonceKey)) {
                return ApiResponse::error(1025, '重复请求，疑似重放攻击', null, 401);
            }
            $nonceTtl = Config::get('encryption.nonce_ttl', 600);
            Cache::store('redis')->set($nonceKey, 1, $nonceTtl);

            // 1.3 RSA 解密 AES key + IV（前 16 字节 key，后 16 字节 IV，共 32 字节）
            $privateKey = Config::get('encryption.private_key');
            $aesKeyIv = '';
            if (!openssl_private_decrypt(
                base64_decode($body['enc_key']),
                $aesKeyIv,
                $privateKey
            )) {
                return ApiResponse::error(1005, '加密密钥解析失败', null, 401);
            }
            if (strlen($aesKeyIv) !== 32) {
                return ApiResponse::error(1005, 'AES 密钥长度异常', null, 401);
            }
            $aesKey = substr($aesKeyIv, 0, 16);
            $iv = substr($aesKeyIv, 16, 16);

            // 1.4 AES 解密原始 JSON 请求体
            $plain = openssl_decrypt(
                base64_decode($body['enc_data']),
                'AES-128-CBC',
                $aesKey,
                OPENSSL_RAW_DATA,
                $iv
            );
            if ($plain === false) {
                return ApiResponse::error(1005, '请求数据解密失败', null, 401);
            }
            // 替换请求 content，供后续业务层读取
            $request->withHeader('Content-Type', 'application/json');
            $request->content = $plain;
            // 标记响应需要加密
            $shouldEncryptResponse = true;
        } else {
            // 非白名单接口但请求未加密 → 拒绝访问
            return ApiResponse::error(1005, '请求必须加密', null, 401);
        }

        // 2. 执行业务
        $response = $next($request);

        // 3. 加密响应体（仅在请求已解密时加密）
        if ($shouldEncryptResponse && $aesKey !== null && $iv !== null) {
            $data = $response->getContent();
            $encData = base64_encode(openssl_encrypt(
                $data,
                'AES-128-CBC',
                $aesKey,
                OPENSSL_RAW_DATA,
                $iv
            ));
            // RSA-SHA256 签名（敏感接口必须验签）
            $privateKey = Config::get('encryption.private_key');
            openssl_sign($data, $signature, $privateKey, OPENSSL_ALGO_SHA256);
            $encryptedResponse = [
                'enc_data' => $encData,
                'sign' => base64_encode($signature),
            ];
            return $response->content(json_encode($encryptedResponse, JSON_UNESCAPED_UNICODE));
        }

        return $response;
    }
}
