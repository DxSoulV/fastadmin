<?php

namespace app\common\library;

/**
 * 统一 API 响应封装
 * 依据 spec2.md 第二章：成功响应 {code:1, msg, data}；失败响应 {code:0, sub_code, msg, data}
 * - 成功响应默认不返回 sub_code
 * - 失败响应必须返回 sub_code（业务错误码枚举见 spec2.md 第二章）
 * - 1008（半径超限）为软提示，code 仍为 1，可通过 success() 第三参数 sub_code 透出
 */
class ApiResponse
{
    /**
     * 成功响应
     * @param mixed $data 业务数据
     * @param string $msg 提示消息
     * @param int $subCode 可选 sub_code 警告码（如 1008 半径截断）
     * @return \think\Response
     */
    public static function success($data = null, string $msg = 'success', int $subCode = null): \think\Response
    {
        $payload = ['code' => 1, 'msg' => $msg, 'data' => $data];
        if ($subCode !== null) {
            $payload['sub_code'] = $subCode;
        }
        return json($payload);
    }

    /**
     * 失败响应（必须包含 sub_code）
     * @param int $subCode 业务错误码（参考 spec2.md 第二章枚举）
     * @param string $msg 错误消息
     * @param mixed $data 附加数据
     * @param int $httpStatus HTTP 状态码（默认 200，Token 错误用 401）
     * @return \think\Response
     */
    public static function error(int $subCode, string $msg, $data = null, int $httpStatus = 200): \think\Response
    {
        return json([
            'code' => 0,
            'sub_code' => $subCode,
            'msg' => $msg,
            'data' => $data,
        ])->code($httpStatus);
    }

    /**
     * 分页响应
     * @param \think\Paginator $paginator
     * @param string $msg
     * @return \think\Response
     */
    public static function paginate($paginator, string $msg = 'success'): \think\Response
    {
        return json([
            'code' => 1,
            'msg' => $msg,
            'data' => [
                'total' => $paginator->total(),
                'per_page' => $paginator->listRows(),
                'current_page' => $paginator->currentPage(),
                'data' => $paginator->items(),
            ],
        ]);
    }
}
