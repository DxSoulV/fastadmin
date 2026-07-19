<?php

namespace app\common\library;

/**
 * 操作日志写入 Trait
 * 依据 spec2.md 3.7 节：在关键操作（登录、设备绑定/解绑、基站增删改、记录删除等）中自动写入 fa_operation_log
 *
 * 使用方式：在需要记录日志的控制器中 use OperationLogTrait; 然后调用 $this->recordAction(...)
 * 依赖：$this->request 上已注入 userId / deviceId（由 JWT 中间件解析后挂载）
 */
trait OperationLogTrait
{
    /**
     * 记录操作日志
     * @param string $module 模块：user/station_4g/station_5g/speed_test/gps/signal/auth
     * @param string $action 动作：login/logout/bind_device/unbind_device/create/update/delete/import/export
     * @param int|null $targetId 操作目标记录 ID
     * @param string|null $description 操作描述
     */
    protected function recordAction(string $module, string $action, ?int $targetId = null, ?string $description = null): void
    {
        $userId = $this->request->userId ?? 0;
        $deviceId = $this->request->deviceId ?? null;
        $ip = $this->request->ip();
        $userAgent = $this->request->header('user-agent', '');

        \app\common\model\OperationLog::create([
            'user_id' => $userId,
            'device_id' => $deviceId,
            'module' => $module,
            'action' => $action,
            'target_id' => $targetId,
            'description' => $description,
            'ip' => $ip,
            'user_agent' => mb_substr($userAgent, 0, 255),
            'createtime' => time(),
        ]);
    }
}
