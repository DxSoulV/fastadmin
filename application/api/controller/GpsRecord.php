<?php

namespace app\api\controller;

use app\common\controller\Api;
use app\common\library\ApiResponse;
use app\common\library\OperationLogTrait;
use app\common\library\RedisCache;
use app\common\model\GpsRecord as GpsRecordModel;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Writer\XLSX\Writer as XLSXWriter;
use think\Db;
use think\Response;

/**
 * 卫星打点记录控制器
 * 依据 spec2.md §4.4 / §4.7 实现：
 * - 批量上传（分批事务 + 1062 去重 + 限流）
 * - 列表 / 我的列表 / 详情 / 修改 / 删除 / 导出
 */
class GpsRecord extends Api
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
        '本地ID', '地址名称', '记录时间', '纬度', '经度', '海拔', '备注',
    ];

    /**
     * 4.4 批量上传卫星打点记录
     * POST /api/gps_record/batch_upload
     */
    public function batch_upload()
    {
        $userId = (int)$this->request->userId;

        $data = json_decode($this->request->getContent(), true) ?: [];
        if (!is_array($data)) {
            $data = [];
        }
        $count = count($data);

        if ($count > self::BATCH_UPLOAD_MAX) {
            return ApiResponse::error(1007, '单次上传数量不能超过 ' . self::BATCH_UPLOAD_MAX . ' 条');
        }
        if ($count === 0) {
            return ApiResponse::success(['uploaded' => 0, 'ids' => [], 'duplicates' => []]);
        }

        $rateCount = RedisCache::incrBatchUploadRate($userId);
        if ($rateCount > 60) {
            return ApiResponse::error(1006, '请求过于频繁，请稍后再试');
        }

        foreach ($data as &$item) {
            $item['user_id'] = $userId;
            unset($item['id'], $item['createtime']);
        }
        unset($item);

        $ids = [];
        $duplicates = [];

        $batches = array_chunk($data, self::BATCH_INSERT_SIZE);
        foreach ($batches as $batch) {
            Db::startTrans();
            try {
                Db::name('gps_record')->insertAll($batch);
                Db::commit();

                $lastId = (int)Db::name('gps_record')->getLastInsID();
                $batchSize = count($batch);
                for ($i = 0; $i < $batchSize; $i++) {
                    $ids[] = $lastId + $i;
                }
            } catch (\Exception $e) {
                Db::rollback();
                $msg = $e->getMessage();
                $code = (int)$e->getCode();
                if ($code === 1062 || strpos($msg, '1062') !== false) {
                    foreach ($batch as $row) {
                        try {
                            Db::startTrans();
                            Db::name('gps_record')->insert($row);
                            Db::commit();
                            $ids[] = (int)Db::name('gps_record')->getLastInsID();
                        } catch (\Exception $e2) {
                            Db::rollback();
                            $msg2 = $e2->getMessage();
                            $code2 = (int)$e2->getCode();
                            if ($code2 === 1062 || strpos($msg2, '1062') !== false) {
                                $existing = Db::name('gps_record')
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
     * 4.7 列表查询
     * GET /api/gps_record/list
     */
    public function list()
    {
        $userId = (int)$this->request->userId;
        $page = (int)$this->request->get('page', 1) ?: 1;
        $limit = (int)$this->request->get('limit', 50) ?: 50;

        $paginator = GpsRecordModel::where('user_id', $userId)
            ->order('id', 'DESC')
            ->paginate($limit, false, ['page' => $page]);

        return ApiResponse::paginate($paginator);
    }

    /**
     * 4.7 我的列表查询
     * GET /api/gps_record/my_list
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
        $keyword = $this->request->get('keyword');

        $query = GpsRecordModel::where('user_id', $userId);

        if ($startTime !== null && $startTime !== '') {
            $query->where('record_time', '>=', (int)$startTime);
        }
        if ($endTime !== null && $endTime !== '') {
            $query->where('record_time', '<=', (int)$endTime);
        }
        if ($keyword !== null && $keyword !== '') {
            $query->whereLike('address_name', '%' . $keyword . '%');
        }

        $paginator = $query->order('id', 'DESC')->paginate($limit, false, ['page' => $page]);

        return ApiResponse::paginate($paginator);
    }

    /**
     * 4.7 详情查询
     * GET /api/gps_record/detail
     */
    public function detail()
    {
        $userId = (int)$this->request->userId;
        $id = (int)$this->request->get('id');
        if ($id <= 0) {
            return ApiResponse::error(1002, '参数错误：id 必填');
        }

        $record = GpsRecordModel::where('id', $id)
            ->where('user_id', $userId)
            ->find();
        if (!$record) {
            return ApiResponse::error(1001, '记录不存在');
        }

        return ApiResponse::success($record->toArray());
    }

    /**
     * 4.7 修改
     * POST /api/gps_record/update
     */
    public function update()
    {
        $userId = (int)$this->request->userId;

        $data = json_decode($this->request->getContent(), true) ?: $this->request->post();
        if (!is_array($data)) {
            $data = [];
        }
        $id = (int)($data['id'] ?? 0);
        if ($id <= 0) {
            return ApiResponse::error(1002, '参数错误：id 必填');
        }

        $record = GpsRecordModel::where('id', $id)
            ->where('user_id', $userId)
            ->find();
        if (!$record) {
            return ApiResponse::error(1001, '记录不存在或无权操作');
        }

        // 允许修改的字段
        $updateData = [];
        if (isset($data['address_name'])) {
            $updateData['address_name'] = (string)$data['address_name'];
        }
        if (isset($data['remark'])) {
            $updateData['remark'] = (string)$data['remark'];
        }
        if (empty($updateData)) {
            return ApiResponse::error(1002, '请传入要修改的字段');
        }

        $record->allowField(true)->save($updateData);

        $this->recordAction('gps', 'update', $id, '修改地点记录');

        return ApiResponse::success(null, '修改成功');
    }

    /**
     * 4.7 删除（支持批量）
     * POST /api/gps_record/delete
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

        $deleted = Db::name('gps_record')
            ->where('id', 'in', $idList)
            ->where('user_id', $userId)
            ->delete();

        $this->recordAction('gps', 'delete', null, '删除地点记录: ' . $deleted . '条');

        return ApiResponse::success(['deleted' => $deleted], '删除成功');
    }

    /**
     * 4.7 导出 Excel
     * GET /api/gps_record/export
     */
    public function export()
    {
        $userId = (int)$this->request->userId;
        $startTime = $this->request->get('start_time');
        $endTime = $this->request->get('end_time');

        $query = Db::name('gps_record')->where('user_id', $userId);
        if ($startTime !== null && $startTime !== '') {
            $query->where('record_time', '>=', (int)$startTime);
        }
        if ($endTime !== null && $endTime !== '') {
            $query->where('record_time', '<=', (int)$endTime);
        }

        $total = $query->count();
        if ($total > self::EXPORT_MAX) {
            return ApiResponse::error(1002, '导出数据超过 10000 条上限，请缩小时间范围后重试');
        }

        $rows = $query->order('id', 'DESC')->select();

        $fileName = 'gps_record_' . date('YmdHis');
        $filePath = RUNTIME_PATH . 'export' . DS . $fileName . '.xlsx';
        @mkdir(dirname($filePath), 0755, true);

        try {
            $writer = new XLSXWriter();
            $writer->openToFile($filePath);
            $writer->addRow(Row::fromValues(self::EXPORT_HEADERS));
            foreach ($rows as $row) {
                $writer->addRow(Row::fromValues([
                    (string)($row['local_id'] ?? ''),
                    (string)($row['address_name'] ?? ''),
                    (string)($row['record_time'] ?? ''),
                    (string)($row['latitude'] ?? ''),
                    (string)($row['longitude'] ?? ''),
                    (string)($row['altitude'] ?? ''),
                    (string)($row['remark'] ?? ''),
                ]));
            }
            $writer->close();
        } catch (\Exception $e) {
            return ApiResponse::error(1002, '导出失败：' . $e->getMessage());
        }

        $this->recordAction('gps', 'export', null, '导出地点记录: ' . $total . '条');

        $content = file_get_contents($filePath);
        return Response::create($content, 'json')->header([
            'Content-Type'        => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Content-Disposition' => 'attachment; filename="' . $fileName . '.xlsx"',
        ]);
    }
}
