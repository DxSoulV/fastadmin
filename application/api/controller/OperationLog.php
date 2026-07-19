<?php

namespace app\api\controller;

use app\common\controller\Api;
use app\common\library\ApiResponse;
use app\common\library\OperationLogTrait;
use app\common\model\OperationLog as OperationLogModel;

/**
 * 操作日志控制器
 * 依据 spec2.md §4.9 实现：
 * - 我的列表 / 详情
 */
class OperationLog extends Api
{
    use OperationLogTrait;

    // 所有方法都需要登录
    protected $noNeedLogin = [];
    // 全部接口免鉴权（前台 API 无需角色校验）
    protected $noNeedRight = '*';

    /**
     * 4.9 我的操作日志列表
     * GET /api/operation_log/my_list
     */
    public function my_list()
    {
        $userId = (int)$this->request->userId;
        $page = (int)$this->request->get('page', 1) ?: 1;
        $limit = (int)$this->request->get('limit', 20) ?: 20;
        if ($limit > 100) {
            $limit = 100;
        }
        $module = $this->request->get('module');
        $action = $this->request->get('action');
        $startTime = $this->request->get('start_time');
        $endTime = $this->request->get('end_time');

        $query = OperationLogModel::where('user_id', $userId);

        if ($module !== null && $module !== '') {
            $query->where('module', $module);
        }
        if ($action !== null && $action !== '') {
            $query->where('action', $action);
        }
        // createtime 为秒级时间戳
        if ($startTime !== null && $startTime !== '') {
            $query->where('createtime', '>=', (int)$startTime);
        }
        if ($endTime !== null && $endTime !== '') {
            $query->where('createtime', '<=', (int)$endTime);
        }

        $paginator = $query
            ->field('id, user_id, device_id, module, action, target_id, description, ip, user_agent, createtime')
            ->order('id', 'DESC')
            ->paginate($limit, false, ['page' => $page]);

        return ApiResponse::paginate($paginator);
    }

    /**
     * 4.9 操作日志详情
     * GET /api/operation_log/detail
     */
    public function detail()
    {
        $userId = (int)$this->request->userId;
        $id = (int)$this->request->get('id');
        if ($id <= 0) {
            return ApiResponse::error(1002, '参数错误：id 必填');
        }

        $record = OperationLogModel::where('id', $id)
            ->where('user_id', $userId)
            ->field('id, user_id, device_id, module, action, target_id, description, ip, user_agent, createtime')
            ->find();
        if (!$record) {
            return ApiResponse::error(1001, '记录不存在');
        }

        return ApiResponse::success($record->toArray());
    }
}
