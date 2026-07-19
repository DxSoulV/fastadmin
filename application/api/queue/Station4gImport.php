<?php
namespace app\api\queue;

use think\Cache;
use think\Db;
use think\queue\Job;
use OpenSpout\Reader\XLSX\Reader as XLSXReader;
use OpenSpout\Writer\XLSX\Writer as XLSXWriter;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Common\Entity\Cell;

/**
 * 4G 工参异步导入队列任务
 * 依据 spec2.md §6.5.2 实现：
 * - 流式读取 Excel，500 行/批 REPLACE INTO 写入
 * - 文件内 ECI 去重，数据库已存在直接覆盖
 * - 实时进度写入 Redis，支持取消机制
 * - 失败明细导出 Excel，操作日志记录
 */
class Station4gImport
{
    // 每批插入行数
    const BATCH_SIZE = 500;
    // 进度 Redis key 前缀
    const PROGRESS_KEY = 'import_progress:';
    // 取消标记 Redis key 前缀
    const CANCEL_KEY = 'import_cancel:';
    // 数据表名
    const TABLE_NAME = 'base_station_4g';
    // 小区缓存 key 前缀
    const CACHE_PREFIX = '4g_cell:';

    // 4G 导入模板表头（与 spec2.md §6.4 一致）
    const TEMPLATE_HEADERS = [
        '站址编号', '站址名', '小区名', '运营商', '省', '市', '区',
        'ENBID', 'CELLID', 'ECI', 'PCI', 'TAC', 'EARFCN', 'BAND', '带宽',
        '覆盖类型', '经度', '纬度', '方位角', '机械倾角', '电子倾角', '天线挂高', '备注',
    ];

    /**
     * 队列任务入口
     * @param Job $job
     * @param mixed $data task_id, user_id, file_path, skip_header, is_public
     */
    public function fire(Job $job, $data)
    {
        $taskId = $data['task_id'];
        $userId = $data['user_id'];
        $filePath = $data['file_path'];
        $skipHeader = $data['skip_header'] ?? 1;
        $isPublic = $data['is_public'] ?? 0;

        // 初始化进度（包含 userId 供控制器取消任务时校验属主）
        $progress = [
            'taskId'        => $taskId,
            'userId'        => $userId,
            'status'        => 'running',
            'totalRows'     => 0,
            'processedRows' => 0,
            'successCount'  => 0,
            'coveredCount'  => 0,
            'failCount'     => 0,
            'failSummary'   => [],
            'failRows'      => [],
            'startTime'     => time(),
            'endTime'       => 0,
            'progress'      => 0,
        ];
        Cache::store('redis')->set(self::PROGRESS_KEY . $taskId, json_encode($progress, JSON_UNESCAPED_UNICODE));

        try {
            // 1. 流式读取 Excel
            $reader = new XLSXReader();
            $reader->open($filePath);

            // 先统计总行数（OpenSpout 不支持直接获取总行数，需流式计数）
            $totalRows = $this->countRows($reader, $skipHeader);
            $progress['totalRows'] = $totalRows;
            Cache::store('redis')->set(self::PROGRESS_KEY . $taskId, json_encode($progress, JSON_UNESCAPED_UNICODE));

            // 重新打开文件开始正式导入（迭代器不可回卷，需 close 后重新 open）
            $reader->close();
            $reader->open($filePath);

            $batch = [];
            $failRows = [];
            $failSummary = [];
            $processed = 0;
            $success = 0;
            $covered = 0;
            $fail = 0;
            $rowIndex = 0;

            foreach ($reader->getSheetIterator() as $sheet) {
                foreach ($sheet->getRowIterator() as $row) {
                    $rowIndex++;
                    if ($skipHeader && $rowIndex === 1) {
                        continue;
                    }

                    $cells = $row->getCells();
                    $rowData = $this->mapRowToStation($cells, $userId, $isPublic);

                    // 2. 行级校验
                    $validateResult = $this->validateRow($rowData);
                    if ($validateResult !== true) {
                        $failRows[] = array_merge($rowData, ['fail_reason' => $validateResult]);
                        $failSummary[$validateResult] = ($failSummary[$validateResult] ?? 0) + 1;
                        $fail++;
                        $processed++;
                        continue;
                    }

                    $batch[] = $rowData;
                    $processed++;

                    // 3. 满一批次执行批量插入
                    if (count($batch) >= self::BATCH_SIZE) {
                        $result = $this->insertBatch($batch, $failRows, $failSummary, $fail);
                        $success += $result['success'];
                        $covered += $result['covered'];
                        $fail = $result['fail'];
                        $failRows = $result['failRows'];
                        $failSummary = $result['failSummary'];
                        $batch = [];

                        // 检查取消标记
                        if (Cache::store('redis')->has(self::CANCEL_KEY . $taskId)) {
                            $progress['status'] = 'cancelled';
                            $progress['endTime'] = time();
                            $progress['processedRows'] = $processed;
                            $progress['successCount'] = $success;
                            $progress['coveredCount'] = $covered;
                            $progress['failCount'] = $fail;
                            $progress['failSummary'] = $failSummary;
                            $progress['progress'] = $totalRows > 0 ? round($processed / $totalRows * 100, 1) : 0;
                            Cache::store('redis')->set(self::PROGRESS_KEY . $taskId, json_encode($progress, JSON_UNESCAPED_UNICODE), 86400 * 7);
                            $job->delete();
                            $this->writeFailFile($taskId, $failRows);
                            $reader->close();
                            Cache::store('redis')->rm('import_lock:' . $userId);
                            return;
                        }

                        // 更新进度
                        $progress['processedRows'] = $processed;
                        $progress['successCount'] = $success;
                        $progress['coveredCount'] = $covered;
                        $progress['failCount'] = $fail;
                        $progress['failSummary'] = $failSummary;
                        $progress['progress'] = $totalRows > 0 ? round($processed / $totalRows * 100, 1) : 0;
                        Cache::store('redis')->set(self::PROGRESS_KEY . $taskId, json_encode($progress, JSON_UNESCAPED_UNICODE));
                    }
                }
            }

            // 4. 处理最后一批
            if (!empty($batch)) {
                $result = $this->insertBatch($batch, $failRows, $failSummary, $fail);
                $success += $result['success'];
                $covered += $result['covered'];
                $fail = $result['fail'];
                $failRows = $result['failRows'];
                $failSummary = $result['failSummary'];
            }

            $reader->close();

            // 5. 完成
            $progress['status'] = 'completed';
            $progress['processedRows'] = $processed;
            $progress['successCount'] = $success;
            $progress['coveredCount'] = $covered;
            $progress['failCount'] = $fail;
            $progress['failSummary'] = $failSummary;
            $progress['endTime'] = time();
            $progress['duration'] = $progress['endTime'] - $progress['startTime'];
            $progress['progress'] = 100;
            Cache::store('redis')->set(self::PROGRESS_KEY . $taskId, json_encode($progress, JSON_UNESCAPED_UNICODE), 86400 * 7);

            // 6. 生成失败明细文件
            if (!empty($failRows)) {
                $failFileUrl = $this->writeFailFile($taskId, $failRows);
                $progress['failFileUrl'] = $failFileUrl;
                Cache::store('redis')->set(self::PROGRESS_KEY . $taskId, json_encode($progress, JSON_UNESCAPED_UNICODE), 86400 * 7);
            }

            // 7. 写入操作日志
            Db::name('operation_log')->insert([
                'user_id'     => $userId,
                'module'      => 'station_4g',
                'action'      => 'import',
                'description' => "4G工参导入: 成功{$success}条, 失败{$fail}条",
                'ip'          => request()->ip(),
                'createtime'  => time(),
            ]);

            // 释放用户锁
            Cache::store('redis')->rm('import_lock:' . $userId);

            $job->delete();
        } catch (\Exception $e) {
            // 异常处理：标记失败、释放锁、删除任务（不重试）
            $progress['status'] = 'failed';
            $progress['endTime'] = time();
            $progress['errorMessage'] = $e->getMessage();
            Cache::store('redis')->set(self::PROGRESS_KEY . $taskId, json_encode($progress, JSON_UNESCAPED_UNICODE), 86400 * 7);
            Cache::store('redis')->rm('import_lock:' . $userId);
            $job->delete();
        }
    }

    /**
     * 批量插入 + 失败逐条降级
     * 策略：文件内重复标记失败；数据库已存在直接覆盖（REPLACE INTO），不视为失败
     * @param array $batch 待插入数据
     * @param array $failRows 失败行引用
     * @param array $failSummary 失败汇总引用
     * @param int $fail 失败计数引用
     * @return array {success, covered, fail, failRows, failSummary}
     */
    private function insertBatch($batch, &$failRows, &$failSummary, &$fail)
    {
        $success = 0;
        $currentFail = 0;
        $covered = 0;

        try {
            // 阶段A：文件内 ECI 去重
            // 同一文件内出现相同 ECI 视为数据错误，标记失败（保留第一条）
            $eciMap = [];
            $dedupBatch = [];
            foreach ($batch as $item) {
                if (isset($eciMap[$item['eci']])) {
                    $failRows[] = array_merge($item, ['fail_reason' => 'ECI重复(文件内)']);
                    $failSummary['ECI重复(文件内)'] = ($failSummary['ECI重复(文件内)'] ?? 0) + 1;
                    $currentFail++;
                } else {
                    $eciMap[$item['eci']] = true;
                    $dedupBatch[] = $item;
                }
            }

            if (empty($dedupBatch)) {
                return [
                    'success'     => 0,
                    'covered'     => 0,
                    'fail'        => $fail + $currentFail,
                    'failRows'    => $failRows,
                    'failSummary' => $failSummary,
                ];
            }

            // 阶段B：查询数据库已存在的 ECI（用于统计 coveredCount 覆盖条数）
            $eciList = array_column($dedupBatch, 'eci');
            $existingCount = Db::name(self::TABLE_NAME)
                ->where('eci', 'in', $eciList)
                ->count();
            $covered = $existingCount;

            // 阶段C：批量插入（REPLACE 模式）+ 兜底降级
            // 命中唯一索引 uk_eci 时：先 DELETE 旧记录，再 INSERT 新记录
            Db::startTrans();
            try {
                Db::name(self::TABLE_NAME)->insertAll($dedupBatch, true);
                Db::commit();
                $success = count($dedupBatch);
            } catch (\Exception $e) {
                Db::rollback();
                // 批量失败降级为逐条插入（仍使用 REPLACE 模式）
                $covered = 0;
                foreach ($dedupBatch as $item) {
                    try {
                        $existed = Db::name(self::TABLE_NAME)->where('eci', $item['eci'])->find();
                        Db::name(self::TABLE_NAME)->insert($item, true);
                        $success++;
                        if ($existed) {
                            $covered++;
                        }
                    } catch (\Exception $e2) {
                        $failRows[] = array_merge($item, ['fail_reason' => '系统错误']);
                        $failSummary['系统错误'] = ($failSummary['系统错误'] ?? 0) + 1;
                        $currentFail++;
                    }
                }
            }

            // 缓存预热：4g_cell:{eci}
            foreach ($dedupBatch as $item) {
                $cacheKey = self::CACHE_PREFIX . $item['eci'];
                Cache::store('redis')->set($cacheKey, json_encode($item, JSON_UNESCAPED_UNICODE), 86400);
            }
        } catch (\Exception $e) {
            // 整批异常，全部标记失败
            foreach ($batch as $item) {
                $failRows[] = array_merge($item, ['fail_reason' => '系统错误']);
                $failSummary['系统错误'] = ($failSummary['系统错误'] ?? 0) + 1;
                $currentFail++;
            }
        }

        return [
            'success'     => $success,
            'covered'     => $covered,
            'fail'        => $fail + $currentFail,
            'failRows'    => $failRows,
            'failSummary' => $failSummary,
        ];
    }

    /**
     * 4G 行级校验
     * @param array $row mapRowToStation 返回的行数据
     * @return true|string 校验通过返回 true，否则返回失败原因字符串
     */
    private function validateRow($row)
    {
        // 必填字段校验
        if (empty($row['site_code'])) return '必填字段缺失(站址编号)';
        if (empty($row['enbid']) || !is_numeric($row['enbid'])) return 'ENBID格式错误';
        if (empty($row['cellid']) || !is_numeric($row['cellid'])) return 'CELLID格式错误';
        if (empty($row['lng']) || !is_numeric($row['lng']) || $row['lng'] < -180 || $row['lng'] > 180) return '经纬度格式错误';
        if (empty($row['lat']) || !is_numeric($row['lat']) || $row['lat'] < -90 || $row['lat'] > 90) return '经纬度格式错误';

        // ECI 校验（若已有）：eci 应等于 enbid * 256 + cellid
        if (isset($row['eci']) && $row['eci'] !== '') {
            $expectedEci = $row['enbid'] * 256 + $row['cellid'];
            if ($row['eci'] != $expectedEci) return 'ECI与ENBID/CELLID不一致';
        }

        return true;
    }

    /**
     * 4G Excel 行映射
     * 字段索引与 6.4 节 4G Excel 模板顺序严格一致：
     * 1站址编号 2站址名 3小区名 4运营商 5省 6市 7区
     * 8ENBID 9CELLID 10ECI(可选) 11PCI 12TAC 13EARFCN
     * 14BAND 15带宽 16覆盖类型 17经度 18纬度
     * 19方位角 20机械倾角 21电子倾角 22天线挂高 23备注
     * @param array $cells Cell 对象数组（OpenSpout v4）
     * @param int $userId
     * @param int $isPublic
     * @return array
     */
    private function mapRowToStation($cells, $userId, $isPublic)
    {
        // OpenSpout v4：将 Cell 对象数组转换为纯值数组
        $values = array_map(function ($c) {
            return $c instanceof Cell ? $c->getValue() : null;
        }, $cells);

        $uid = $isPublic ? 0 : $userId;
        $enbid = intval($values[7] ?? 0);    // 第8列 ENBID
        $cellid = intval($values[8] ?? 0);   // 第9列 CELLID
        $eci = isset($values[9]) && trim((string)$values[9]) !== '' ? intval($values[9]) : $enbid * 256 + $cellid;
        $lng = floatval($values[16] ?? 0);   // 第17列 经度
        $lat = floatval($values[17] ?? 0);   // 第18列 纬度

        return [
            'user_id'    => $uid,
            'site_code'  => trim((string)($values[0] ?? '')),      // 第1列
            'site_name'  => trim((string)($values[1] ?? '')),      // 第2列
            'cell_name'  => trim((string)($values[2] ?? '')),      // 第3列
            'carrier'    => trim((string)($values[3] ?? '')),      // 第4列
            'province'   => trim((string)($values[4] ?? '')),      // 第5列
            'city'       => trim((string)($values[5] ?? '')),      // 第6列
            'district'   => trim((string)($values[6] ?? '')),      // 第7列
            'enbid'      => $enbid,                                // 第8列
            'cellid'     => $cellid,                               // 第9列
            'eci'        => $eci,                                  // 第10列
            'pci'        => intval($values[10] ?? 0),              // 第11列
            'tac'        => intval($values[11] ?? 0),              // 第12列
            'earfcn'     => intval($values[12] ?? 0),              // 第13列
            'band'       => trim((string)($values[13] ?? '')),     // 第14列
            'bandwidth'  => trim((string)($values[14] ?? '')),     // 第15列
            'cover_type' => trim((string)($values[15] ?? '')),     // 第16列
            'lng'        => $lng,                                  // 第17列
            'lat'        => $lat,                                  // 第18列
            'geom'       => Db::raw("ST_SRID(POINT({$lng}, {$lat}), 4326)"),
            'azimuth'    => isset($values[18]) ? floatval($values[18]) : null,    // 第19列
            'mech_tilt'  => isset($values[19]) ? floatval($values[19]) : null,    // 第20列
            'elec_tilt'  => isset($values[20]) ? floatval($values[20]) : null,    // 第21列
            'ant_height' => isset($values[21]) ? floatval($values[21]) : null,    // 第22列
            'remark'     => isset($values[22]) ? trim((string)$values[22]) : null, // 第23列
            'status'     => 'normal',
            'createtime' => time(),
            'updatetime' => time(),
        ];
    }

    /**
     * 写入失败明细 Excel 文件
     * @param string $taskId
     * @param array $failRows 失败行数据（含 fail_reason）
     * @return string 失败文件 URL
     */
    private function writeFailFile($taskId, $failRows)
    {
        $fileName = $taskId . '_fail.xlsx';
        $filePath = ROOT_PATH . 'public' . DS . 'uploads' . DS . 'import_fail' . DS . $fileName;
        $dir = dirname($filePath);
        if (!is_dir($dir)) {
            @mkdir($dir, 0755, true);
        }

        try {
            $writer = new XLSXWriter();
            $writer->openToFile($filePath);

            // 表头：4G 模板字段 + "失败原因" 列
            $headers = array_merge(self::TEMPLATE_HEADERS, ['失败原因']);
            $writer->addRow(Row::fromValues($headers));

            // 逐行写入失败数据（按 4G 模板字段顺序 + 失败原因）
            foreach ($failRows as $row) {
                $rowValues = [
                    (string)($row['site_code'] ?? ''),
                    (string)($row['site_name'] ?? ''),
                    (string)($row['cell_name'] ?? ''),
                    (string)($row['carrier'] ?? ''),
                    (string)($row['province'] ?? ''),
                    (string)($row['city'] ?? ''),
                    (string)($row['district'] ?? ''),
                    (string)($row['enbid'] ?? ''),
                    (string)($row['cellid'] ?? ''),
                    (string)($row['eci'] ?? ''),
                    (string)($row['pci'] ?? ''),
                    (string)($row['tac'] ?? ''),
                    (string)($row['earfcn'] ?? ''),
                    (string)($row['band'] ?? ''),
                    (string)($row['bandwidth'] ?? ''),
                    (string)($row['cover_type'] ?? ''),
                    (string)($row['lng'] ?? ''),
                    (string)($row['lat'] ?? ''),
                    isset($row['azimuth']) ? (string)$row['azimuth'] : '',
                    isset($row['mech_tilt']) ? (string)$row['mech_tilt'] : '',
                    isset($row['elec_tilt']) ? (string)$row['elec_tilt'] : '',
                    isset($row['ant_height']) ? (string)$row['ant_height'] : '',
                    (string)($row['remark'] ?? ''),
                    (string)($row['fail_reason'] ?? ''),
                ];
                $writer->addRow(Row::fromValues($rowValues));
            }

            $writer->close();
        } catch (\Exception $e) {
            // 写入失败不影响主流程，仅记录日志
            \think\Log::error('4G导入失败明细文件写入异常: ' . $e->getMessage());
        }

        return '/uploads/import_fail/' . $fileName;
    }

    /**
     * 流式统计 Excel 总行数
     * @param XLSXReader $reader 已打开的 reader
     * @param int $skipHeader 是否跳过表头
     * @return int
     */
    private function countRows($reader, $skipHeader)
    {
        $count = 0;
        foreach ($reader->getSheetIterator() as $sheet) {
            foreach ($sheet->getRowIterator() as $row) {
                $count++;
            }
        }
        return $skipHeader ? max(0, $count - 1) : $count;
    }
}
