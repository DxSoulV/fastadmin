<?php

namespace app\api\controller;

use app\common\controller\Api;
use app\common\library\ApiResponse;
use app\common\library\OperationLogTrait;
use app\common\library\RedisCache;
use app\common\library\VipPolicy;
use app\common\model\BaseStation4g as BaseStation4gModel;
use app\common\model\User as UserModel;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Writer\XLSX\Writer as XLSXWriter;
use think\Cache;
use think\Db;
use think\Queue;

/**
 * 4G 基站工参管理控制器
 * 依据 spec2.md §4.2.1 / §4.2.3 / §4.2.5 / §4.2.5.1 实现：
 * - 列表 / 详情 / 增删改 / 我的列表 / Excel 异步导入 / 模板下载
 * - 数据归属与公共数据保护（user_id=0 禁止前台改删）
 * - VIP 分级限额（半径/每页/每日查询次数）
 * - byCell 高频接口 Redis 缓存 + 空穿透保护
 */
class BaseStation4g extends Api
{
    use OperationLogTrait;

    // 仅 exportTemplate 免登录；其余接口均需登录
    protected $noNeedLogin = ['exportTemplate'];
    // 全部接口免鉴权（前台 API 无需角色校验）
    protected $noNeedRight = '*';

    // 列表按需返回字段白名单（与表结构对齐，排除内部 geom 字段）
    const ALLOWED_FIELDS = [
        'id', 'user_id', 'site_code', 'site_name', 'cell_name', 'carrier',
        'province', 'city', 'district', 'enbid', 'cellid', 'eci', 'pci',
        'tac', 'earfcn', 'band', 'bandwidth', 'cover_type', 'lng', 'lat',
        'azimuth', 'mech_tilt', 'elec_tilt', 'ant_height', 'remark',
        'status', 'createtime', 'updatetime',
    ];

    // 4G 导入模板表头（与 spec2.md §6.4 一致）
    const TEMPLATE_HEADERS = [
        '站址编号', '站址名', '小区名', '运营商', '省', '市', '区',
        'ENBID', 'CELLID', 'ECI', 'PCI', 'TAC', 'EARFCN', 'BAND', '带宽',
        '覆盖类型', '经度', '纬度', '方位角', '机械倾角', '电子倾角', '天线挂高', '备注',
    ];

    // 导入文件大小上限（50MB）
    const IMPORT_MAX_SIZE = 52428800;

    /**
     * 4.2.1 按地理范围分页查询 4G 基站
     * GET /api/base_station_4g/list
     */
    public function list()
    {
        $userId = (int)$this->request->userId;
        $user = UserModel::get($userId);
        if (!$user) {
            return ApiResponse::error(1005, '用户不存在', null, 401);
        }
        $isVip = VipPolicy::isVip((int)$user->is_vip, (int)$user->vip_expiretime);

        // 非校验通过前先校验每日查询次数
        if (!$isVip) {
            $dailyCount = RedisCache::getDailyQuery($userId);
            if ($dailyCount >= VipPolicy::NORMAL_DAILY_QUERY_LIMIT) {
                return ApiResponse::error(1009, '今日查询次数已达上限');
            }
        }

        // 入参
        $lng = $this->request->get('lng');
        $lat = $this->request->get('lat');
        $radius = $this->request->get('radius');
        $siteName = $this->request->get('site_name');
        $eci = $this->request->get('eci');
        $enbid = $this->request->get('enbid');
        $cellid = $this->request->get('cellid');
        $pci = $this->request->get('pci');
        $carrier = $this->request->get('carrier');
        $fields = $this->request->get('fields');
        $page = (int)$this->request->get('page', 1) ?: 1;
        $limit = (int)$this->request->get('limit', 100) ?: 100;

        // 截断 limit
        $limit = VipPolicy::clampLimit($limit, $isVip);

        $subCode = null;
        $hasGeoQuery = ($lng !== null && $lat !== null && $radius !== null && $lng !== '' && $lat !== '' && $radius !== '');
        if ($hasGeoQuery) {
            $lng = (float)$lng;
            $lat = (float)$lat;
            $radius = (int)$radius;
            list($radius, $truncated) = VipPolicy::clampRadius($radius, $isVip);
            if ($truncated) {
                $subCode = 1008;
            }
        }

        // 通过校验后增加每日查询计数（非 VIP）
        if (!$isVip) {
            RedisCache::incrDailyQuery($userId);
        }

        // 构建查询
        $query = BaseStation4gModel::where('status', 'normal');

        // 地理查询：MBRContains + ST_Distance_Sphere
        if ($hasGeoQuery) {
            $degree = $radius / 111000;
            // 强制转换为数值，避免 SQL 注入
            $lngSql = sprintf('%.6f', $lng);
            $latSql = sprintf('%.6f', $lat);
            $degSql = sprintf('%.8f', $degree);
            $radiusSql = (int)$radius;
            $geoSql = "MBRContains(ST_GeomFromText(CONCAT('POLYGON(('" .
                "{$lngSql}-{$degSql}, ' ', {$latSql}-{$degSql}, ','" .
                ", {$lngSql}+{$degSql}, ' ', {$latSql}-{$degSql}, ','" .
                ", {$lngSql}+{$degSql}, ' ', {$latSql}+{$degSql}, ','" .
                ", {$lngSql}-{$degSql}, ' ', {$latSql}+{$degSql}, ','" .
                ", {$lngSql}-{$degSql}, ' ', {$latSql}-{$degSql}" .
                "'))'), 4326), geom) AND ST_Distance_Sphere(geom, POINT({$lngSql}, {$latSql})) <= {$radiusSql}";
            $query->whereRaw($geoSql);
        }

        // 关键字筛选
        if ($siteName !== null && $siteName !== '') {
            $query->whereLike('site_name', '%' . $siteName . '%');
        }
        if ($eci !== null && $eci !== '') {
            $query->where('eci', (int)$eci);
        }
        if ($enbid !== null && $enbid !== '') {
            $query->where('enbid', (int)$enbid);
        }
        if ($cellid !== null && $cellid !== '') {
            $query->where('cellid', (int)$cellid);
        }
        if ($pci !== null && $pci !== '') {
            $query->where('pci', (int)$pci);
        }
        if ($carrier !== null && $carrier !== '') {
            $query->where('carrier', $carrier);
        }

        // fields 按需返回
        if ($fields !== null && $fields !== '') {
            $fieldArr = array_filter(array_map('trim', explode(',', $fields)), 'strlen');
            $safeFields = array_values(array_intersect($fieldArr, self::ALLOWED_FIELDS));
            if (!empty($safeFields)) {
                $query->field($safeFields);
            }
        }

        // 排序 + 分页
        $paginator = $query->order('id', 'DESC')->paginate($limit, false, ['page' => $page]);

        $data = [
            'total'        => $paginator->total(),
            'per_page'     => $paginator->listRows(),
            'current_page' => $paginator->currentPage(),
            'data'         => $paginator->items(),
        ];

        if ($subCode !== null) {
            return ApiResponse::success($data, 'success', $subCode);
        }
        return ApiResponse::success($data);
    }

    /**
     * 4.2.3 按小区标识查询 4G 服务小区（基站拉线功能专用）
     * GET /api/base_station_4g/by_cell?eci=
     */
    public function byCell()
    {
        $eci = $this->request->get('eci');
        if ($eci === null || $eci === '' || !ctype_digit((string)$eci)) {
            return ApiResponse::error(1002, 'eci 参数非法');
        }
        $eci = (int)$eci;

        $cached = RedisCache::getCell('4g', (string)$eci);
        if ($cached === 'null') {
            return ApiResponse::error(1001, 'ECI 基站不存在');
        }
        if ($cached !== null) {
            return ApiResponse::success($cached);
        }

        $station = BaseStation4gModel::where('eci', $eci)->where('status', 'normal')->find();
        if (!$station) {
            RedisCache::setCellNull('4g', (string)$eci);
            return ApiResponse::error(1001, 'ECI 基站不存在');
        }

        $stationData = $station->toArray();
        RedisCache::setCell('4g', (string)$eci, $stationData);
        return ApiResponse::success($stationData);
    }

    /**
     * 4.2.5 新增 4G 工参
     * POST /api/base_station_4g/create
     */
    public function create()
    {
        $userId = (int)$this->request->userId;

        $data = $this->request->post();
        if (!is_array($data) || empty($data)) {
            // 兼容 JSON 请求体
            $json = $this->request->getContent();
            $decoded = json_decode($json, true);
            if (is_array($decoded)) {
                $data = $decoded;
            }
        }
        if (empty($data)) {
            return ApiResponse::error(1002, '请求数据为空');
        }

        // 移除由模型自动管理的字段
        unset($data['user_id'], $data['createtime'], $data['updatetime'], $data['geom']);
        // 自动注入当前登录用户
        $data['user_id'] = $userId;
        // 默认 status
        if (!isset($data['status']) || $data['status'] === '') {
            $data['status'] = 'normal';
        }

        try {
            $station = new BaseStation4gModel();
            $station->allowField(true)->save($data);
        } catch (\InvalidArgumentException $e) {
            // ECI 与 ENBID/CELLID 不一致
            return ApiResponse::error(1002, 'ECI 与 ENBID/CELLID 不一致');
        } catch (\Exception $e) {
            // 检测唯一索引冲突（MySQL 1062）
            $msg = $e->getMessage();
            $code = (int)$e->getCode();
            if ($code === 1062 || strpos($msg, '1062') !== false) {
                return ApiResponse::error(1003, 'ECI 已存在');
            }
            return ApiResponse::error(1002, '创建失败：' . $msg);
        }

        $this->recordAction('station_4g', 'create', (int)$station->id, '新增4G基站: ' . (string)($data['site_code'] ?? ''));

        return ApiResponse::success([
            'id'  => (int)$station->id,
            'eci' => (int)$station->eci,
        ], '创建成功');
    }

    /**
     * 4.2.5 修改 4G 工参
     * POST /api/base_station_4g/update
     */
    public function update()
    {
        $userId = (int)$this->request->userId;
        $id = (int)$this->request->post('id');
        if ($id <= 0) {
            // 兼容 JSON 请求体
            $json = $this->request->getContent();
            $decoded = json_decode($json, true);
            if (is_array($decoded) && isset($decoded['id'])) {
                $id = (int)$decoded['id'];
            }
        }
        if ($id <= 0) {
            return ApiResponse::error(1002, '参数错误：id 必填');
        }

        $station = BaseStation4gModel::get($id);
        if (!$station) {
            return ApiResponse::error(1001, '记录不存在');
        }

        // 数据归属校验：公共数据（user_id=0）或他人数据禁止修改
        $ownerId = (int)$station->getData('user_id');
        if ($ownerId === 0 || $ownerId !== $userId) {
            return ApiResponse::error(1012, '无权操作该工参数据');
        }

        $oldEci = (int)$station->getData('eci');

        $data = $this->request->post();
        if (!is_array($data) || empty($data)) {
            $json = $this->request->getContent();
            $decoded = json_decode($json, true);
            if (is_array($decoded)) {
                $data = $decoded;
            }
        }

        // 禁止修改 user_id；移除由模型自动管理的字段
        unset($data['id'], $data['user_id'], $data['createtime'], $data['updatetime'], $data['geom']);

        try {
            $station->allowField(true)->save($data);
        } catch (\InvalidArgumentException $e) {
            return ApiResponse::error(1002, 'ECI 与 ENBID/CELLID 不一致');
        } catch (\Exception $e) {
            $msg = $e->getMessage();
            $code = (int)$e->getCode();
            if ($code === 1062 || strpos($msg, '1062') !== false) {
                return ApiResponse::error(1003, 'ECI 已存在');
            }
            return ApiResponse::error(1002, '修改失败：' . $msg);
        }

        $newEci = (int)$station->getData('eci');
        // 清理旧 eci 与新 eci 的 Redis 缓存
        RedisCache::delCell('4g', (string)$oldEci);
        if ($newEci !== $oldEci) {
            RedisCache::delCell('4g', (string)$newEci);
        }

        $this->recordAction('station_4g', 'update', $id, '修改4G基站');

        return ApiResponse::success(null, '修改成功');
    }

    /**
     * 4.2.5 删除 4G 工参（支持批量）
     * POST /api/base_station_4g/delete
     */
    public function delete()
    {
        $userId = (int)$this->request->userId;

        // 兼容 JSON 请求体
        $postData = $this->request->post();
        if (!is_array($postData) || empty($postData)) {
            $json = $this->request->getContent();
            $decoded = json_decode($json, true);
            if (is_array($decoded)) {
                $postData = $decoded;
            }
        }

        $idList = [];
        if (isset($postData['ids']) && !empty($postData['ids'])) {
            $ids = $postData['ids'];
            $idList = is_array($ids) ? $ids : array_filter(explode(',', (string)$ids));
        } elseif (isset($postData['id']) && $postData['id']) {
            $idList = [$postData['id']];
        }

        if (empty($idList)) {
            return ApiResponse::error(1002, '请指定要删除的记录 ID');
        }
        $idList = array_map('intval', $idList);

        $stations = BaseStation4gModel::where('id', 'in', $idList)->select();
        if (count($stations) === 0) {
            return ApiResponse::error(1001, '记录不存在');
        }

        // 数据归属校验：每条记录必须属于当前用户
        foreach ($stations as $station) {
            $ownerId = (int)$station->getData('user_id');
            if ($ownerId === 0 || $ownerId !== $userId) {
                return ApiResponse::error(1012, '无权操作该工参数据');
            }
        }

        // 逐条删除并清理缓存
        $deleted = 0;
        foreach ($stations as $station) {
            $eci = (int)$station->getData('eci');
            $id = (int)$station->id;
            $station->delete();
            RedisCache::delCell('4g', (string)$eci);
            $this->recordAction('station_4g', 'delete', $id, '删除4G基站: ' . $eci);
            $deleted++;
        }

        return ApiResponse::success(['deleted' => $deleted], '删除成功');
    }

    /**
     * 4.2.5 我的 4G 工参列表
     * GET /api/base_station_4g/my_list
     */
    public function myList()
    {
        $userId = (int)$this->request->userId;
        $page = (int)$this->request->get('page', 1) ?: 1;
        $limit = (int)$this->request->get('limit', 20) ?: 20;

        $query = BaseStation4gModel::where('user_id', $userId);

        $siteName = $this->request->get('site_name');
        if ($siteName !== null && $siteName !== '') {
            $query->whereLike('site_name', '%' . $siteName . '%');
        }
        $carrier = $this->request->get('carrier');
        if ($carrier !== null && $carrier !== '') {
            $query->where('carrier', $carrier);
        }
        $eci = $this->request->get('eci');
        if ($eci !== null && $eci !== '') {
            $query->where('eci', (int)$eci);
        }
        $enbid = $this->request->get('enbid');
        if ($enbid !== null && $enbid !== '') {
            $query->where('enbid', (int)$enbid);
        }

        $paginator = $query->order('id', 'DESC')->paginate($limit, false, ['page' => $page]);

        return ApiResponse::success([
            'total'        => $paginator->total(),
            'per_page'     => $paginator->listRows(),
            'current_page' => $paginator->currentPage(),
            'data'         => $paginator->items(),
        ]);
    }

    /**
     * 4.2.5.1 上传 Excel 并创建异步导入任务
     * POST /api/base_station_4g/import
     * multipart/form-data，明文传输
     */
    public function import()
    {
        $userId = (int)$this->request->userId;
        if ($userId <= 0) {
            return ApiResponse::error(1005, '未登录', null, 401);
        }

        $file = $this->request->file('file');
        if (!$file) {
            return ApiResponse::error(1002, '请选择要上传的文件');
        }

        $originalName = $file->getInfo('name');
        $size = (int)$file->getInfo('size');
        $ext = strtolower(pathinfo((string)$originalName, PATHINFO_EXTENSION));

        // 文件格式校验
        if (!in_array($ext, ['xlsx', 'xls'])) {
            return ApiResponse::error(1002, '文件格式不支持，仅支持 .xlsx/.xls');
        }
        // 文件大小校验
        if ($size <= 0) {
            return ApiResponse::error(1002, '文件大小异常');
        }
        if ($size > self::IMPORT_MAX_SIZE) {
            return ApiResponse::error(1002, '文件大小不能超过 50MB');
        }

        $skipHeader = (int)$this->request->post('skip_header', 1) ?: 1;
        $isPublic = (int)$this->request->post('is_public', 0) ? 1 : 0;

        // 单用户并发锁
        if (!RedisCache::acquireImportLock($userId)) {
            return ApiResponse::error(3001, '当前已有导入任务进行中，请稍后再试');
        }

        // 生成 task_id
        $taskId = 'import_4g_' . date('YmdHis') . '_' . substr(md5(uniqid('', true)), 0, 6);

        // 存储路径：runtime/import_station_4g/{userId}_{taskId}.{ext}
        $uploadDir = RUNTIME_PATH . 'import_station_4g' . DS;
        if (!is_dir($uploadDir)) {
            @mkdir($uploadDir, 0755, true);
        }
        $saveName = $userId . '_' . $taskId . '.' . $ext;
        $filePath = $uploadDir . $saveName;

        $info = $file->move($uploadDir, $saveName);
        if (!$info) {
            RedisCache::releaseImportLock($userId);
            return ApiResponse::error(1002, '文件保存失败');
        }

        // 推入 think-queue 队列
        $taskData = [
            'task_id'     => $taskId,
            'user_id'     => $userId,
            'file_path'   => $filePath,
            'skip_header' => $skipHeader,
            'is_public'   => $isPublic,
        ];
        try {
            Queue::push(\app\api\queue\Station4gImport::class, $taskData, 'station_import');
        } catch (\Exception $e) {
            // 推入队列失败：释放锁并清理临时文件
            RedisCache::releaseImportLock($userId);
            @unlink($filePath);
            return ApiResponse::error(1002, '导入任务创建失败：' . $e->getMessage());
        }

        // 初始化 Redis 进度（camelCase key 与队列任务保持一致）
        $progress = [
            'taskId'        => $taskId,
            'userId'        => $userId,
            'status'        => 'pending',
            'totalRows'     => 0,
            'processedRows' => 0,
            'successCount'  => 0,
            'coveredCount'  => 0,
            'failCount'     => 0,
            'progress'      => 0,
            'startTime'     => time(),
            'endTime'       => 0,
            'duration'      => 0,
            'failSummary'   => [],
            'failFileUrl'   => '',
            'fileName'      => (string)$originalName,
        ];
        Cache::store('redis')->set('import_progress:' . $taskId, json_encode($progress, JSON_UNESCAPED_UNICODE), 86400 * 7);

        return ApiResponse::success([
            'taskId'   => $taskId,
            'fileName' => (string)$originalName,
            'fileSize' => $size,
            'status'   => 'pending',
        ], '导入任务已创建');
    }

    /**
     * 4.2.5.1 查询导入进度
     * GET /api/base_station_4g/import_status?task_id=
     */
    public function importStatus()
    {
        $taskId = $this->request->get('task_id');
        if (!$taskId) {
            return ApiResponse::error(1002, 'task_id 不能为空');
        }

        $raw = Cache::store('redis')->get('import_progress:' . $taskId);
        if (!$raw) {
            return ApiResponse::error(1002, '任务不存在或已过期');
        }

        $progress = json_decode($raw, true);
        if (!is_array($progress)) {
            return ApiResponse::error(1002, '任务进度数据异常');
        }

        // 进度查询仅返回进度相关字段
        $data = [
            'taskId'        => $progress['taskId'] ?? $taskId,
            'status'        => $progress['status'] ?? 'pending',
            'totalRows'     => (int)($progress['totalRows'] ?? 0),
            'processedRows' => (int)($progress['processedRows'] ?? 0),
            'successCount'  => (int)($progress['successCount'] ?? 0),
            'failCount'     => (int)($progress['failCount'] ?? 0),
            'progress'      => isset($progress['progress']) ? (float)$progress['progress'] : 0,
            'startTime'     => (int)($progress['startTime'] ?? 0),
        ];

        return ApiResponse::success($data);
    }

    /**
     * 4.2.5.1 获取导入结果（含失败明细下载）
     * GET /api/base_station_4g/import_result?task_id=
     */
    public function importResult()
    {
        $taskId = $this->request->get('task_id');
        if (!$taskId) {
            return ApiResponse::error(1002, 'task_id 不能为空');
        }

        $raw = Cache::store('redis')->get('import_progress:' . $taskId);
        if (!$raw) {
            return ApiResponse::error(1002, '任务不存在或已过期');
        }

        $progress = json_decode($raw, true);
        if (!is_array($progress)) {
            return ApiResponse::error(1002, '任务结果数据异常');
        }

        $data = [
            'taskId'       => $progress['taskId'] ?? $taskId,
            'status'       => $progress['status'] ?? 'pending',
            'totalRows'    => (int)($progress['totalRows'] ?? 0),
            'successCount' => (int)($progress['successCount'] ?? 0),
            'failCount'    => (int)($progress['failCount'] ?? 0),
            'coveredCount' => (int)($progress['coveredCount'] ?? 0),
            'startTime'    => (int)($progress['startTime'] ?? 0),
            'endTime'      => (int)($progress['endTime'] ?? 0),
            'duration'     => (int)($progress['duration'] ?? 0),
            'failSummary'  => $progress['failSummary'] ?? [],
            'failFileUrl'  => $progress['failFileUrl'] ?? '',
        ];

        return ApiResponse::success($data, '导入完成');
    }

    /**
     * 4.2.5.1 取消导入任务
     * POST /api/base_station_4g/import_cancel
     */
    public function importCancel()
    {
        $userId = (int)$this->request->userId;

        // 兼容 JSON 请求体
        $taskId = $this->request->post('task_id');
        if (!$taskId) {
            $json = $this->request->getContent();
            $decoded = json_decode($json, true);
            if (is_array($decoded) && isset($decoded['task_id'])) {
                $taskId = $decoded['task_id'];
            }
        }
        if (!$taskId) {
            return ApiResponse::error(1002, 'task_id 不能为空');
        }

        // 从 Redis 进度中读取 userId 校验属主
        $raw = Cache::store('redis')->get('import_progress:' . $taskId);
        if (!$raw) {
            return ApiResponse::error(1002, '任务不存在或已过期');
        }
        $progress = json_decode($raw, true);
        if (!is_array($progress) || (int)($progress['userId'] ?? 0) !== $userId) {
            return ApiResponse::error(1002, '无权操作该任务');
        }

        // 写入取消标记（队列任务在下一批次前检查）
        Cache::store('redis')->set('import_cancel:' . $taskId, 1, 7200);

        return ApiResponse::success(null, '已取消');
    }

    /**
     * 4.2.5 / §6.4 下载 4G 工参导入模板
     * GET /api/base_station_4g/export_template
     * 在加密白名单中，无需加密；同时 noNeedLogin，无需登录
     */
    public function exportTemplate()
    {
        $tempFile = tempnam(sys_get_temp_dir(), '4g_template_') . '.xlsx';
        try {
            $writer = new XLSXWriter();
            $writer->openToFile($tempFile);
            $writer->addRow(Row::fromValues(self::TEMPLATE_HEADERS));
            $writer->close();

            $content = file_get_contents($tempFile);
            if ($content === false) {
                return ApiResponse::error(1002, '模板生成失败');
            }
            $fileSize = strlen($content);

            return \think\Response::create($content)
                ->header([
                    'Content-Type'        => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                    'Content-Disposition' => 'attachment; filename="4g_station_template.xlsx"',
                    'Content-Length'      => $fileSize,
                    'Cache-Control'       => 'max-age=0',
                    'Pragma'              => 'public',
                ]);
        } catch (\Exception $e) {
            return ApiResponse::error(1002, '模板生成失败：' . $e->getMessage());
        } finally {
            if (is_file($tempFile)) {
                @unlink($tempFile);
            }
        }
    }
}
