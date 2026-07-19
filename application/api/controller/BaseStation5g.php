<?php

namespace app\api\controller;

use app\common\controller\Api;
use app\common\library\ApiResponse;
use app\common\library\OperationLogTrait;
use app\common\library\RedisCache;
use app\common\library\VipPolicy;
use app\common\model\BaseStation5g as BaseStation5gModel;
use app\common\model\User as UserModel;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Writer\XLSX\Writer as XLSXWriter;
use think\Cache;
use think\Db;
use think\Queue;
use think\Response;

/**
 * 5G 基站工参管理控制器
 * 依据 spec2.md §4.2.2 / §4.2.4 / §4.2.6 / §4.2.6.1 实现：
 * - 列表 / 详情 / 增删改 / 我的列表 / Excel 异步导入 / 模板下载
 * - 数据归属与公共数据保护（user_id=0 禁止前台改删）
 * - VIP 分级限额（半径/每页/每日查询次数）
 * - byCell 高频接口 Redis 缓存 + 空穿透保护
 * - NCI 为 36bit 大整数（最大 68719476735），全程字符串处理，禁止 intval()
 */
class BaseStation5g extends Api
{
    use OperationLogTrait;

    // 仅 exportTemplate 免登录；其余接口均需登录
    protected $noNeedLogin = ['exportTemplate'];
    // 全部接口免鉴权（前台 API 无需角色校验）
    protected $noNeedRight = '*';

    // 列表按需返回字段白名单（与表结构对齐，排除内部 geom 字段）
    const ALLOWED_FIELDS = [
        'id', 'user_id', 'site_code', 'site_name', 'cell_name', 'carrier',
        'province', 'city', 'district', 'gnbid', 'cellid', 'nci', 'band',
        'arfcn_ssb', 'gscn', 'arfcn', 'pci', 'tac', 'network_mode',
        'cover_type', 'lng', 'lat', 'azimuth', 'mech_tilt', 'elec_tilt',
        'ant_height', 'remark', 'status', 'createtime', 'updatetime',
    ];

    // 5G 导入模板表头（与 spec2.md §6.4 一致）
    const TEMPLATE_HEADERS = [
        '站址编码', '站址名', '小区名', '运营商', '省', '市', '区',
        'GNBID', 'CELLID', 'NCI', 'BAND', 'SSB ARFCN', 'GSCN', 'ARFCN',
        'PCI', 'TAC', '组网方式', '覆盖类型', '经度', '纬度',
        '方位角', '机械倾角', '电子倾角', '天线挂高', '备注',
    ];

    // 导入文件大小上限（50MB）
    const IMPORT_MAX_SIZE = 52428800;

    // NCI 上限（36bit：2^36 - 1 = 68719476735）
    const NCI_MAX = '68719476735';
    // NCI 字符串最大长度
    const NCI_MAX_LEN = 16;

    /**
     * 4.2.2 按地理范围分页查询 5G 基站
     * GET /api/base_station_5g/list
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

        // 入参（nci 强制按字符串接收）
        $lng = $this->request->get('lng');
        $lat = $this->request->get('lat');
        $radius = $this->request->get('radius');
        $siteName = $this->request->get('site_name');
        $nci = $this->request->get('nci', '', 'trim');
        $gnbid = $this->request->get('gnbid');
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
        $query = BaseStation5gModel::where('status', 'normal');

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
        // NCI 字符串精确匹配（ctype_digit 防注入，字符串传给 BIGINT 列自动转换）
        if ($nci !== null && $nci !== '' && ctype_digit($nci)) {
            $query->where('nci', $nci);
        }
        if ($gnbid !== null && $gnbid !== '') {
            $query->where('gnbid', (int)$gnbid);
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
     * 4.2.4 按小区标识查询 5G 服务小区（基站拉线功能专用）
     * GET /api/base_station_5g/by_cell?nci=
     * NCI 为 36bit 大整数，全程字符串处理，禁止 intval()
     */
    public function byCell()
    {
        // 强制按字符串接收 NCI
        $nciStr = $this->request->param('nci', '', 'trim');
        // 校验：必须为纯数字、长度 <= 16、值 <= 68719476735
        if ($nciStr === '' || !ctype_digit($nciStr) || strlen($nciStr) > self::NCI_MAX_LEN || bccomp($nciStr, self::NCI_MAX) > 0) {
            return ApiResponse::error(1002, 'nci 参数非法');
        }

        // Redis 缓存查询
        $cached = RedisCache::getCell('5g', $nciStr);
        if ($cached === 'null') {
            return ApiResponse::error(1001, 'NCI 基站不存在');
        }
        if ($cached !== null) {
            return ApiResponse::success($cached);
        }

        // DB 查询（nci 字符串传给 BIGINT 列自动转换）
        $station = BaseStation5gModel::where('nci', $nciStr)->where('status', 'normal')->find();
        if (!$station) {
            RedisCache::setCellNull('5g', $nciStr);
            return ApiResponse::error(1001, 'NCI 基站不存在');
        }

        // 模型 $type 已将 nci 设为 string，toArray() 后 nci 仍为字符串
        $stationData = $station->toArray();
        RedisCache::setCell('5g', $nciStr, $stationData);
        return ApiResponse::success($stationData);
    }

    /**
     * 4.2.6 新增 5G 工参
     * POST /api/base_station_5g/create
     * NCI 由模型 mutator 用 bcmath 自动计算；若手动传入则用 bccomp 校验一致性
     */
    public function create()
    {
        $userId = (int)$this->request->userId;

        $data = $this->request->post();
        if (!is_array($data) || empty($data)) {
            // 兼容 JSON 请求体
            $data = json_decode($this->request->getContent(), true) ?: [];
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
        // NCI 强制字符串处理（避免大整数精度丢失）
        if (isset($data['nci'])) {
            $data['nci'] = (string)$data['nci'];
        }

        try {
            $station = new BaseStation5gModel();
            $station->allowField(true)->save($data);
        } catch (\InvalidArgumentException $e) {
            // NCI 与 GNBID/CELLID 不一致
            return ApiResponse::error(1002, 'NCI 与 GNBID/CELLID 不一致');
        } catch (\Exception $e) {
            // 检测唯一索引冲突（MySQL 1062）
            $msg = $e->getMessage();
            $code = (int)$e->getCode();
            if ($code === 1062 || strpos($msg, '1062') !== false) {
                return ApiResponse::error(1003, 'NCI 已存在');
            }
            return ApiResponse::error(1002, '创建失败：' . $msg);
        }

        $this->recordAction('station_5g', 'create', (int)$station->id, '新增5G基站: ' . (string)($data['site_code'] ?? ''));

        // 返回新 ID 与计算后的 NCI 字符串
        return ApiResponse::success([
            'id'  => (int)$station->id,
            'nci' => (string)$station->getData('nci'),
        ], '创建成功');
    }

    /**
     * 4.2.6 修改 5G 工参
     * POST /api/base_station_5g/update
     * 若 gnbid/cellid 变更，由模型 mutator 用 bcmath 自动重算 nci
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

        $station = BaseStation5gModel::get($id);
        if (!$station) {
            return ApiResponse::error(1001, '记录不存在');
        }

        // 数据归属校验：公共数据（user_id=0）或他人数据禁止修改
        $ownerId = (int)$station->getData('user_id');
        if ($ownerId === 0 || $ownerId !== $userId) {
            return ApiResponse::error(1012, '无权操作该工参数据');
        }

        // 旧 NCI 字符串（用于清理缓存）
        $oldNciStr = (string)$station->getData('nci');

        $data = $this->request->post();
        if (!is_array($data) || empty($data)) {
            $data = json_decode($this->request->getContent(), true) ?: [];
        }

        // 禁止修改 user_id；移除由模型自动管理的字段
        unset($data['id'], $data['user_id'], $data['createtime'], $data['updatetime'], $data['geom']);
        // NCI 强制字符串处理
        if (isset($data['nci'])) {
            $data['nci'] = (string)$data['nci'];
        }

        try {
            $station->allowField(true)->save($data);
        } catch (\InvalidArgumentException $e) {
            return ApiResponse::error(1002, 'NCI 与 GNBID/CELLID 不一致');
        } catch (\Exception $e) {
            $msg = $e->getMessage();
            $code = (int)$e->getCode();
            if ($code === 1062 || strpos($msg, '1062') !== false) {
                return ApiResponse::error(1003, 'NCI 已存在');
            }
            return ApiResponse::error(1002, '修改失败：' . $msg);
        }

        // 新 NCI 字符串（gnbid/cellid 可能已变更）
        $newNciStr = (string)$station->getData('nci');
        // 清理旧 NCI 与新 NCI 的 Redis 缓存
        RedisCache::delCell('5g', $oldNciStr);
        if ($newNciStr !== $oldNciStr) {
            RedisCache::delCell('5g', $newNciStr);
        }

        $this->recordAction('station_5g', 'update', $id, '修改5G基站');

        return ApiResponse::success(null, '修改成功');
    }

    /**
     * 4.2.6 删除 5G 工参（支持批量）
     * POST /api/base_station_5g/delete
     */
    public function delete()
    {
        $userId = (int)$this->request->userId;

        // 兼容 form-data 与 JSON 请求体
        $postData = $this->request->post();
        if (!is_array($postData) || empty($postData)) {
            $postData = json_decode($this->request->getContent(), true) ?: [];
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

        $stations = BaseStation5gModel::where('id', 'in', $idList)->select();
        if (count($stations) === 0) {
            return ApiResponse::error(1001, '记录不存在');
        }

        // 数据归属校验：每条记录必须属于当前用户，公共数据（user_id=0）禁止删除
        foreach ($stations as $station) {
            $ownerId = (int)$station->getData('user_id');
            if ($ownerId === 0 || $ownerId !== $userId) {
                return ApiResponse::error(1012, '无权操作该工参数据');
            }
        }

        // 逐条删除并清理缓存
        $deleted = 0;
        foreach ($stations as $station) {
            // NCI 字符串（getData 获取原始值）
            $nciStr = (string)$station->getData('nci');
            $id = (int)$station->id;
            $station->delete();
            RedisCache::delCell('5g', $nciStr);
            $this->recordAction('station_5g', 'delete', $id, '删除5G基站: ' . $nciStr);
            $deleted++;
        }

        return ApiResponse::success(['deleted' => $deleted], '删除成功');
    }

    /**
     * 4.2.6 我的 5G 工参列表
     * GET /api/base_station_5g/my_list
     */
    public function myList()
    {
        $userId = (int)$this->request->userId;
        $page = (int)$this->request->get('page', 1) ?: 1;
        $limit = (int)$this->request->get('limit', 20) ?: 20;

        $query = BaseStation5gModel::where('user_id', $userId);

        $siteName = $this->request->get('site_name');
        if ($siteName !== null && $siteName !== '') {
            $query->whereLike('site_name', '%' . $siteName . '%');
        }
        $carrier = $this->request->get('carrier');
        if ($carrier !== null && $carrier !== '') {
            $query->where('carrier', $carrier);
        }
        // NCI 字符串接收
        $nci = $this->request->get('nci', '', 'trim');
        if ($nci !== null && $nci !== '' && ctype_digit($nci)) {
            $query->where('nci', $nci);
        }
        $gnbid = $this->request->get('gnbid');
        if ($gnbid !== null && $gnbid !== '') {
            $query->where('gnbid', (int)$gnbid);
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
     * 4.2.6.1 上传 Excel 并创建异步导入任务
     * POST /api/base_station_5g/import
     * multipart/form-data，明文传输
     * 4G/5G 共用同一把锁 import_lock:{user_id}（用户有 4G 导入进行中时，5G 也无法启动）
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

        // 单用户并发锁（4G/5G 共用同一把锁）
        if (!RedisCache::acquireImportLock($userId)) {
            return ApiResponse::error(3001, '当前已有导入任务进行中，请稍后再试');
        }

        // 生成 task_id
        $taskId = 'import_5g_' . date('YmdHis') . '_' . substr(md5(uniqid('', true)), 0, 6);

        // 存储路径：runtime/import_station_5g/{userId}_{taskId}.{ext}
        $uploadDir = RUNTIME_PATH . 'import_station_5g' . DS;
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
            Queue::push(\app\api\queue\Station5gImport::class, $taskData, 'station_import');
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
     * 4.2.6.1 查询导入进度
     * GET /api/base_station_5g/import_status?task_id=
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
     * 4.2.6.1 获取导入结果（含失败明细下载）
     * GET /api/base_station_5g/import_result?task_id=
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
     * 4.2.6.1 取消导入任务
     * POST /api/base_station_5g/import_cancel
     */
    public function importCancel()
    {
        $userId = (int)$this->request->userId;

        // 兼容 form-data 与 JSON 请求体
        $taskId = $this->request->post('task_id');
        if (!$taskId) {
            $decoded = json_decode($this->request->getContent(), true);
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
     * 4.2.6 / §6.4 下载 5G 工参导入模板
     * GET /api/base_station_5g/export_template
     * 在加密白名单中，无需加密；同时 noNeedLogin，无需登录
     */
    public function exportTemplate()
    {
        $tempFile = tempnam(sys_get_temp_dir(), '5g_template_') . '.xlsx';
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

            return Response::create($content)
                ->header([
                    'Content-Type'        => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                    'Content-Disposition' => 'attachment; filename="5g_station_template.xlsx"',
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
