<?php

namespace app\api\controller;

use app\common\controller\Api;
use app\common\library\ApiResponse;
use app\common\library\OperationLogTrait;
use app\common\library\RedisCache;
use app\common\model\SpeedTestRecord as SpeedTestRecordModel;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Writer\XLSX\Writer as XLSXWriter;
use think\Db;
use think\Response;

/**
 * 测速记录控制器
 * 依据 spec2.md §4.3 / §4.6 实现：
 * - 批量上传（分批事务 + 1062 去重 + 限流）
 * - 列表 / 我的列表 / 详情 / 删除 / 导出
 */
class SpeedTestRecord extends Api
{
    use OperationLogTrait;

    // 所有方法都需要登录
    protected $noNeedLogin = [];
    // 全部接口免鉴权（前台 API 无需角色校验）
    protected $noNeedRight = '*';

    // 单次批量上传上限
    const BATCH_UPLOAD_MAX = 500;
    // 分批写入大小
    const BATCH_INSERT_SIZE = 200;
    // 导出数据上限
    const EXPORT_MAX = 10000;

    // 导出表头
    const EXPORT_HEADERS = [
        '本地ID', '测试时间', 'ENBID/GNBID', 'CELLID', 'RSRP', 'SINR', 'RSRQ', 'RSSI',
        'IP地址', '延迟', '抖动', '下行速率', '上行速率', '下行峰值', '上行峰值', '网络类型',
    ];

    /**
     * 4.3 批量上传测速记录
     * POST /api/speed_test_record/batch_upload
     */
    public function batch_upload()
    {
        $userId = (int)$this->request->userId;

        // 接收 JSON 数组
        $data = json_decode($this->request->getContent(), true) ?: [];
        if (!is_array($data)) {
            $data = [];
        }
        $count = count($data);

        // 单次上限校验
        if ($count > self::BATCH_UPLOAD_MAX) {
            return ApiResponse::error(1007, '单次上传数量不能超过 ' . self::BATCH_UPLOAD_MAX . ' 条');
        }
        if ($count === 0) {
            return ApiResponse::success(['uploaded' => 0, 'ids' => [], 'duplicates' => []]);
        }

        // 限流：60 秒内最多 60 次
        $rateCount = RedisCache::incrBatchUploadRate($userId);
        if ($rateCount > 60) {
            return ApiResponse::error(1006, '请求过于频繁，请稍后再试');
        }

        // 为每条数据注入 user_id
        foreach ($data as &$item) {
            $item['user_id'] = $userId;
            // 移除由模型自动管理的字段
            unset($item['id'], $item['createtime']);
        }
        unset($item);

        $ids = [];          // 成功插入的云端 id（与请求顺序对应，重复项也填充对应 id）
        $duplicates = [];   // 被去重的 local_id 列表

        // 按 BATCH_INSERT_SIZE 条/批拆分
        $batches = array_chunk($data, self::BATCH_INSERT_SIZE);
        foreach ($batches as $batch) {
            Db::startTrans();
            try {
                Db::name('speed_test_record')->insertAll($batch);
                Db::commit();

                // 获取本批插入的 id（getLastInsID 仅返回第一条，需查询）
                $lastId = (int)Db::name('speed_test_record')->getLastInsID();
                $batchSize = count($batch);
                for ($i = 0; $i < $batchSize; $i++) {
                    $ids[] = $lastId + $i;
                }
            } catch (\Exception $e) {
                Db::rollback();
                // 检测唯一索引冲突（MySQL 1062）
                $msg = $e->getMessage();
                $code = (int)$e->getCode();
                if ($code === 1062 || strpos($msg, '1062') !== false) {
                    // 批次冲突：逐条插入
                    foreach ($batch as $row) {
                        try {
                            Db::startTrans();
                            Db::name('speed_test_record')->insert($row);
                            Db::commit();
                            $ids[] = (int)Db::name('speed_test_record')->getLastInsID();
                        } catch (\Exception $e2) {
                            Db::rollback();
                            $msg2 = $e2->getMessage();
                            $code2 = (int)$e2->getCode();
                            if ($code2 === 1062 || strpos($msg2, '1062') !== false) {
                                // 冲突：查询已存在的云端 id
                                $existing = Db::name('speed_test_record')
                                    ->where('user_id', $userId)
                                    ->where('local_id', $row['local_id'] ?? 0)
                                    ->value('id');
                                $ids[] = (int)$existing;
                                $duplicates[] = $row['local_id'] ?? 0;
                            } else {
                                throw $e2;
                            }
                        }
                    }
                } else {
                    throw $e;
                }
            }
        }

        return ApiResponse::success([
            'uploaded'   => $count,
            'ids'        => $ids,
            'duplicates' => $duplicates,
        ]);
    }

    /**
     * 4.6 列表查询
     * GET /api/speed_test_record/list
     */
    public function list()
    {
        $userId = (int)$this->request->userId;
        $page = (int)$this->request->get('page', 1) ?: 1;
        $limit = (int)$this->request->get('limit', 50) ?: 50;
        $startTime = $this->request->get('start_time');
        $endTime = $this->request->get('end_time');

        $query = SpeedTestRecordModel::where('user_id', $userId);

        if ($startTime !== null && $startTime !== '') {
            $query->where('test_time', '>=', (int)$startTime);
        }
        if ($endTime !== null && $endTime !== '') {
            $query->where('test_time', '<=', (int)$endTime);
        }

        $paginator = $query->order('id', 'DESC')->paginate($limit, false, ['page' => $page]);

        return ApiResponse::paginate($paginator);
    }

    /**
     * 4.6 我的列表查询
     * GET /api/speed_test_record/my_list
     */
    public function my_list()
    {
        $userId = (int)$this->request->userId;
        $page = (int)$this->request->get('page', 1) ?: 1;
        $limit = (int)$this->request->get('limit', 20) ?: 20;
        if ($limit > 100) {
            $limit = 100;
        }
        $startTime = $this->request->get('start_time');
        $endTime = $this->request->get('end_time');
        $networkType = $this->request->get('network_type');
        $order = $this->request->get('order', 'test_time desc');
        // 白名单校验排序字段，防止 SQL 注入
        $allowedOrders = [
            'test_time desc'   => ['test_time', 'DESC'],
            'test_time asc'    => ['test_time', 'ASC'],
            'id desc'          => ['id', 'DESC'],
            'id asc'           => ['id', 'ASC'],
            'createtime desc'  => ['createtime', 'DESC'],
            'createtime asc'   => ['createtime', 'ASC'],
        ];
        $orderKey = strtolower(trim($order));
        if (!isset($allowedOrders[$orderKey])) {
            $orderKey = 'test_time desc';
        }
        list($orderField, $orderDir) = $allowedOrders[$orderKey];

        $query = SpeedTestRecordModel::where('user_id', $userId);

        if ($startTime !== null && $startTime !== '') {
            $query->where('test_time', '>=', (int)$startTime);
        }
        if ($endTime !== null && $endTime !== '') {
            $query->where('test_time', '<=', (int)$endTime);
        }
        if ($networkType !== null && $networkType !== '') {
            $query->where('network_type', $networkType);
        }

        $paginator = $query->order($orderField, $orderDir)->paginate($limit, false, ['page' => $page]);

        return ApiResponse::paginate($paginator);
    }

    /**
     * 4.6 详情查询
     * GET /api/speed_test_record/detail
     */
    public function detail()
    {
        $userId = (int)$this->request->userId;
        $id = (int)$this->request->get('id');
        if ($id <= 0) {
            return ApiResponse::error(1002, '参数错误：id 必填');
        }

        $record = SpeedTestRecordModel::where('id', $id)
            ->where('user_id', $userId)
            ->find();
        if (!$record) {
            return ApiResponse::error(1001, '记录不存在');
        }

        return ApiResponse::success($record->toArray());
    }

    /**
     * 4.6 删除（支持批量）
     * POST /api/speed_test_record/delete
     */
    public function delete()
    {
        $userId = (int)$this->request->userId;

        $postData = json_decode($this->request->getContent(), true) ?: $this->request->post();
        if (!is_array($postData)) {
            $postData = [];
        }
        $idList = $postData['ids'] ?? [];
        if (!is_array($idList)) {
            $idList = array_filter(explode(',', (string)$idList));
        }
        if (empty($idList)) {
            return ApiResponse::error(1002, '请指定要删除的记录 ID');
        }
        $idList = array_map('intval', $idList);
        $idList = array_filter($idList, function ($id) {
            return $id > 0;
        });

        $deleted = Db::name('speed_test_record')
            ->where('id', 'in', $idList)
            ->where('user_id', $userId)
            ->delete();

        $this->recordAction('speed_test', 'delete', null, '删除测速记录: ' . $deleted . '条');

        return ApiResponse::success(['deleted' => $deleted], '删除成功');
    }

    /**
     * 4.6 导出 Excel
     * GET /api/speed_test_record/export
     */
    public function export()
    {
        $userId = (int)$this->request->userId;
        $startTime = $this->request->get('start_time');
        $endTime = $this->request->get('end_time');

        $query = Db::name('speed_test_record')->where('user_id', $userId);
        if ($startTime !== null && $startTime !== '') {
            $query->where('test_time', '>=', (int)$startTime);
        }
        if ($endTime !== null && $endTime !== '') {
            $query->where('test_time', '<=', (int)$endTime);
        }

        $total = $query->count();
        if ($total > self::EXPORT_MAX) {
            return ApiResponse::error(1002, '导出数据超过 10000 条上限，请缩小时间范围后重试');
        }

        $rows = $query->order('id', 'DESC')->select();

        $fileName = 'speed_test_record_' . date('YmdHis');
        $filePath = RUNTIME_PATH . 'export' . DS . $fileName . '.xlsx';
        @mkdir(dirname($filePath), 0755, true);

        try {
            $writer = new XLSXWriter();
            $writer->openToFile($filePath);
            $writer->addRow(Row::fromValues(self::EXPORT_HEADERS));
            foreach ($rows as $row) {
                $writer->addRow(Row::fromValues([
                    (string)($row['local_id'] ?? ''),
                    (string)($row['test_time'] ?? ''),
                    (string)($row['enb_id_or_gnb_id'] ?? ''),
                    (string)($row['cell_id'] ?? ''),
                    (string)($row['rsrp'] ?? ''),
                    (string)($row['sinr'] ?? ''),
                    (string)($row['rsrq'] ?? ''),
                    (string)($row['rssi'] ?? ''),
                    (string)($row['ip_address'] ?? ''),
                    (string)($row['latency'] ?? ''),
                    (string)($row['jitter'] ?? ''),
                    (string)($row['dl_rate'] ?? ''),
                    (string)($row['ul_rate'] ?? ''),
                    (string)($row['dl_rate_max'] ?? ''),
                    (string)($row['ul_rate_max'] ?? ''),
                    (string)($row['network_type'] ?? ''),
                ]));
            }
            $writer->close();
        } catch (\Exception $e) {
            return ApiResponse::error(1002, '导出失败：' . $e->getMessage());
        }

        $this->recordAction('speed_test', 'export', null, '导出测速记录: ' . $total . '条');

        $content = file_get_contents($filePath);
        return Response::create($content, 'json')->header([
            'Content-Type'        => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Content-Disposition' => 'attachment; filename="' . $fileName . '.xlsx"',
        ]);
    }
}
