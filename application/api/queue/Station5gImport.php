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
 * 5G 工参异步导入队列任务
 * 依据 spec2.md §6.5.3 实现：
 * - 流式读取 Excel，500 行/批 REPLACE INTO 写入
 * - 文件内 NCI 去重，数据库已存在直接覆盖
 * - NCI 全程字符串处理（禁止 intval），使用 bcmath 计算/比较
 * - 实时进度写入 Redis，支持取消机制
 * - 失败明细导出 Excel，操作日志记录
 */
class Station5gImport
{
    // 每批插入行数
    const BATCH_SIZE = 500;
    // 进度 Redis key 前缀
    const PROGRESS_KEY = 'import_progress:';
    // 取消标记 Redis key 前缀
    const CANCEL_KEY = 'import_cancel:';
    // 数据表名
    const TABLE_NAME = 'base_station_5g';
    // 小区缓存 key 前缀
    const CACHE_PREFIX = '5g_cell:';

    // 5G 导入模板表头（与 spec2.md §6.4 一致，无 bandwidth，多 arfcn_ssb/gscn/arfcn/network_mode）
    const TEMPLATE_HEADERS = [
        '站址编码', '站址名', '小区名', '运营商', '省', '市', '区',
        'GNBID', 'CELLID', 'NCI', 'BAND', 'SSB ARFCN', 'GSCN', 'ARFCN',
        'PCI', 'TAC', '组网方式', '覆盖类型', '经度', '纬度',
        '方位角', '机械倾角', '电子倾角', '天线挂高', '备注',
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
                'module'      => 'station_5g',
                'action'      => 'import',
                'description' => "5G工参导入: 成功{$success}条, 失败{$fail}条",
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
     * 批量插入 + 失败逐条降级（5G 版本，去重字段为 nci）
     * 策略：文件内重复标记失败；数据库已存在直接覆盖（REPLACE INTO），不视为失败
     * 注意：NCI 全程字符串比较，避免精度问题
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
            // 阶段A：文件内 NCI 去重（字符串比较）
            // 同一文件内出现相同 NCI 视为数据错误，标记失败（保留第一条）
            $nciMap = [];
            $dedupBatch = [];
            foreach ($batch as $item) {
                if (isset($nciMap[$item['nci']])) {
                    $failRows[] = array_merge($item, ['fail_reason' => 'NCI重复(文件内)']);
                    $failSummary['NCI重复(文件内)'] = ($failSummary['NCI重复(文件内)'] ?? 0) + 1;
                    $currentFail++;
                } else {
                    $nciMap[$item['nci']] = true;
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

            // 阶段B：查询数据库已存在的 NCI（用于统计 coveredCount 覆盖条数）
            $nciList = array_column($dedupBatch, 'nci');
            $existingCount = Db::name(self::TABLE_NAME)
                ->where('nci', 'in', $nciList)
                ->count();
            $covered = $existingCount;

            // 阶段C：批量插入（REPLACE 模式）+ 兜底降级
            // 命中唯一索引 uk_nci 时：先 DELETE 旧记录，再 INSERT 新记录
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
                        $existed = Db::name(self::TABLE_NAME)->where('nci', $item['nci'])->find();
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

            // 缓存预热：5g_cell:{nci}，nci 为字符串
            foreach ($dedupBatch as $item) {
                $cacheKey = self::CACHE_PREFIX . $item['nci'];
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
     * 5G 行级校验
     * 注意：NCI 校验使用 bccomp 字符串比较，避免隐式 int 转换导致精度丢失
     * @param array $row mapRowToStation 返回的行数据
     * @return true|string 校验通过返回 true，否则返回失败原因字符串
     */
    private function validateRow($row)
    {
        // 必填字段校验
        if (empty($row['site_code'])) return '必填字段缺失(站址编号)';
        if (empty($row['gnbid']) || !is_numeric($row['gnbid']) || $row['gnbid'] < 0 || $row['gnbid'] > 16777215) return 'GNBID格式错误';
        if (empty($row['cellid']) || !is_numeric($row['cellid']) || $row['cellid'] < 0 || $row['cellid'] > 4095) return 'CELLID格式错误';
        if (empty($row['lng']) || !is_numeric($row['lng']) || $row['lng'] < -180 || $row['lng'] > 180) return '经纬度格式错误';
        if (empty($row['lat']) || !is_numeric($row['lat']) || $row['lat'] < -90 || $row['lat'] > 90) return '经纬度格式错误';

        // NCI 校验（若已填）：使用 bccomp 字符串比较，避免隐式 int 转换
        if (isset($row['nci']) && $row['nci'] !== '') {
            // 校验 NCI 是否为纯数字且在 36 位整数范围 [0, 68719476735] 内
            if (!ctype_digit($row['nci'])) return 'NCI格式错误';
            $maxNci = '68719476735';
            if (bccomp($row['nci'], $maxNci) > 0) return 'NCI格式错误';

            // 校验 NCI 与 GNBID/CELLID 一致性：nci = gnbid * 4096 + cellid
            $expectedNci = bcadd(bcmul($row['gnbid'], 4096), $row['cellid']);
            if (bccomp($row['nci'], $expectedNci) !== 0) return 'NCI与GNBID/CELLID不一致';
        }

        return true;
    }

    /**
     * 5G Excel 行映射（NCI 全程字符串处理）
     * 字段索引与 6.4 节 5G Excel 模板顺序严格一致：
     * 1站址编码 2站址名 3小区名 4运营商 5省 6市 7区
     * 8GNBID 9CELLID 10NCI 11BAND 12SSB_ARFCN 13GSCN 14ARFCN
     * 15PCI 16TAC 17组网方式 18覆盖类型 19经度 20纬度
     * 21方位角 22机械倾角 23电子倾角 24天线挂高 25备注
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
        $gnbid = intval($values[7] ?? 0);           // 第8列 GNBID（≤16777215，可安全 intval）
        $cellid = intval($values[8] ?? 0);          // 第9列 CELLID（≤4095，可安全 intval）

        // ★ 关键：第10列 NCI 必须按字符串接收，禁止 intval()
        $nciStr = isset($values[9]) ? trim((string)$values[9]) : '';
        if ($nciStr === '') {
            // 未填则由 GNBID × 4096 + CELLID 计算（bcmath，返回字符串）
            $nciStr = bcadd(bcmul($gnbid, 4096), $cellid);
        }

        $lng = floatval($values[18] ?? 0);          // 第19列 经度
        $lat = floatval($values[19] ?? 0);          // 第20列 纬度

        return [
            'user_id'      => $uid,
            'site_code'    => trim((string)($values[0] ?? '')),      // 第1列
            'site_name'    => trim((string)($values[1] ?? '')),      // 第2列
            'cell_name'    => trim((string)($values[2] ?? '')),      // 第3列
            'carrier'      => trim((string)($values[3] ?? '')),      // 第4列
            'province'     => trim((string)($values[4] ?? '')),      // 第5列
            'city'         => trim((string)($values[5] ?? '')),      // 第6列
            'district'     => trim((string)($values[6] ?? '')),      // 第7列
            'gnbid'        => $gnbid,                                // 第8列
            'cellid'       => $cellid,                               // 第9列
            'nci'          => $nciStr,                               // 第10列，字符串存入 bigint unsigned 字段
            'band'         => trim((string)($values[10] ?? '')),     // 第11列
            'arfcn_ssb'    => intval($values[11] ?? 0),              // 第12列
            'gscn'         => intval($values[12] ?? 0),              // 第13列
            'arfcn'        => intval($values[13] ?? 0),              // 第14列
            'pci'          => intval($values[14] ?? 0),              // 第15列
            'tac'          => intval($values[15] ?? 0),              // 第16列
            'network_mode' => trim((string)($values[16] ?? '')),     // 第17列
            'cover_type'   => trim((string)($values[17] ?? '')),     // 第18列
            'lng'          => $lng,                                  // 第19列
            'lat'          => $lat,                                  // 第20列
            'geom'         => Db::raw("ST_SRID(POINT({$lng}, {$lat}), 4326)"),
            'azimuth'      => isset($values[20]) ? floatval($values[20]) : null,    // 第21列
            'mech_tilt'    => isset($values[21]) ? floatval($values[21]) : null,    // 第22列
            'elec_tilt'    => isset($values[22]) ? floatval($values[22]) : null,    // 第23列
            'ant_height'   => isset($values[23]) ? floatval($values[23]) : null,    // 第24列
            'remark'       => isset($values[24]) ? trim((string)$values[24]) : null, // 第25列
            'status'       => 'normal',
            'createtime'   => time(),
            'updatetime'   => time(),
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

            // 表头：5G 模板字段 + "失败原因" 列
            $headers = array_merge(self::TEMPLATE_HEADERS, ['失败原因']);
            $writer->addRow(Row::fromValues($headers));

            // 逐行写入失败数据（按 5G 模板字段顺序 + 失败原因，NCI 保持字符串）
            foreach ($failRows as $row) {
                $rowValues = [
                    (string)($row['site_code'] ?? ''),
                    (string)($row['site_name'] ?? ''),
                    (string)($row['cell_name'] ?? ''),
                    (string)($row['carrier'] ?? ''),
                    (string)($row['province'] ?? ''),
                    (string)($row['city'] ?? ''),
                    (string)($row['district'] ?? ''),
                    (string)($row['gnbid'] ?? ''),
                    (string)($row['cellid'] ?? ''),
                    (string)($row['nci'] ?? ''),
                    (string)($row['band'] ?? ''),
                    (string)($row['arfcn_ssb'] ?? ''),
                    (string)($row['gscn'] ?? ''),
                    (string)($row['arfcn'] ?? ''),
                    (string)($row['pci'] ?? ''),
                    (string)($row['tac'] ?? ''),
                    (string)($row['network_mode'] ?? ''),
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
            \think\Log::error('5G导入失败明细文件写入异常: ' . $e->getMessage());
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
