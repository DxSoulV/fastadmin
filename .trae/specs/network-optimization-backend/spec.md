# 网优随心 - FastAdmin 后端二次开发 Spec

> 本 spec 基于 `/workspace/spec2.md`（网优随心 - FastAdmin 后端开发规格书 spec2）整理，
> 目标是基于现有 FastAdmin 1.x（ThinkPHP 5.1）项目完成面向 Android APP 的完整后端开发，
> 确保所有 API 字段与 Android 端 Room Entity / DTO 严格对齐。

## Why

Android 网优工具 APP 需要配套后端实现以下能力：
1. 用户登录/注册（复用 FastAdmin `fa_user`，扩展 VIP/设备绑定字段）
2. 4G/5G 基站工参查询（按地理范围分页 + 按 ECI/NCI 单参数精确查询）
3. 测速记录、卫星打点记录、信号采集记录的云端双向同步
4. 基站拉线功能：根据当前占用小区的 ECI（4G）/ NCI（5G）查询对应基站工参
5. 工程师自上传工参的 CRUD + Excel 异步批量导入
6. APP 对接安全规范：JWT 双 Token + RSA/AES 混合加密 + 设备绑定全链路校验

## What Changes

### 基础设施
- **新增 6 张业务表**（`fa_base_station_4g`、`fa_base_station_5g`、`fa_speed_test_record`、`fa_gps_record`、`fa_signal_record`、`fa_operation_log`），均含 ECI/NCI 唯一索引 + `geom` 空间索引
- **扩展 `fa_user` 表**：新增 `is_vip`/`vip_expiretime`/`device_id`/`device_bindtime`/`device_model` 字段
- **新增 6 个 Model**：`BaseStation4g`、`BaseStation5g`、`SpeedTestRecord`、`GpsRecord`、`SignalRecord`、`OperationLog`
- **新增公共 Trait**：`OperationLogTrait`（自动写操作日志）、`ApiResponse`（统一响应 + sub_code）

### 中间件层（`application/api/middleware/`）
- `SnakeToCamel`：响应字段 snake_case → camelCase 自动转换
- `EncryptionMiddleware`：RSA-2048 + AES-128-CBC 混合加密 + timestamp/nonce 防重放
- `TokenMiddleware`：JWT 双 Token 验签 + 黑名单校验
- `DeviceCheckMiddleware`：JWT 中 device_id 与 fa_user 表绑定 device_id 全链路一致性校验

### API 控制器（`application/api/controller/`）
- **User.php**（扩展）：`login`（含 device_id 绑定）、`register`、`profile`、`profileUpdate`、`bindDevice`、`unbindDevice`、`vipStatus`、`changePassword`、`refreshToken`、`logout`
- **Common.php**（扩展）：`publicKey`（获取 RSA 公钥）
- **BaseStation4g.php**（新增）：`list`、`byCell`、`create`、`update`、`delete`、`myList`、`import`、`importStatus`、`importResult`、`importCancel`、`exportTemplate`
- **BaseStation5g.php**（新增）：同 4G（NCI 全程字符串处理，bcmath 计算）
- **SpeedTestRecord.php**（新增）：`batchUpload`、`list`、`myList`、`detail`、`delete`、`export`
- **GpsRecord.php**（新增）：`batchUpload`、`list`、`myList`、`detail`、`update`、`delete`、`export`
- **SignalRecord.php**（新增）：`batchUpload`、`list`、`myList`、`delete`、`clear`、`export`
- **OperationLog.php**（新增）：`myList`、`detail`

### 异步队列（`application/api/queue/`）
- `Station4gImport`：4G Excel 流式导入（OpenSpout + think-queue + Redis 进度）
- `Station5gImport`：5G Excel 流式导入（NCI 字符串处理 + bcmath）
- **配置**：`application/extra/queue.php` Redis 驱动 + 队列名 `station_import`
- **依赖**：`composer require topthink/think-queue` + `openspout/openspout`

### 后台管理（admin 端）
- 6 张表的 FastAdmin CRUD（菜单 + 控制器 + 视图 + JS）
- 用户管理扩展字段展示

### **BREAKING** 变更
- API 响应统一改为 `{ code, msg, data }`，失败时**必须**返回 `sub_code`（Android 需新增 `subCode` 字段）
- 字段命名统一 camelCase（由 `SnakeToCamel` 中间件统一转换）
- 数值字段统一原生数字类型（不再转字符串）
- 非白名单接口**必须**加密传输（明文请求返回 `sub_code=1005`）
- 登录必须传 `device_id`，未传或格式错误返回 `sub_code=1002`
- 公共数据（`user_id=0`）禁止前台修改/删除（返回 `sub_code=1012`）

## Impact

### 受影响的现有代码
- `application/api/controller/User.php` — 扩展 login/register，新增 6 个方法
- `application/api/controller/Common.php` — 新增 publicKey 方法
- `application/common/model/User.php` — 新增 VIP/设备字段访问器
- `application/common/library/Auth.php` — 扩展 JWT 双 Token 签发逻辑
- `application/api/middleware.php` — 注册 4 个新中间件
- `application/api/config.php` — 加密/JWT/Redis 配置
- `application/route.php` 或 `application/api/route.php` — 路由声明

### 新增的代码与配置
- `application/api/middleware/` 4 个中间件文件
- `application/api/queue/` 2 个队列任务类
- `application/api/controller/` 6 个新控制器
- `application/common/model/` 6 个新 Model
- `application/common/library/ApiResponse.php`（或 Trait）
- `application/common/library/OperationLogTrait.php`
- `application/extra/queue.php`
- `application/extra/encryption.php`（RSA 密钥配置）
- `application/extra/jwt.php`（JWT 配置）
- `application/admin/controller/` 6 个后台 CRUD 控制器
- `application/admin/view/` 对应视图
- `public/assets/js/backend/` 对应 JS
- SQL 建表脚本（`application/admin/command/Install/` 或单独迁移文件）

### 外部依赖
- PHP 扩展：`bcmath`、`openssl`、`redis`、`pdo_mysql`
- Composer 包：`topthink/think-queue`、`openspout/openspout`、`firebase/php-jwt`
- Redis 服务（DB 0 缓存 / DB 1 队列）
- MySQL 5.7+（支持 `ST_Distance_Sphere` + SRID 4326 空间索引）

## ADDED Requirements

### Requirement: 统一响应格式与 sub_code 错误码
系统 SHALL 对所有 API 接口返回统一结构 `{ code, msg, data }`，code=1 表示成功，code=0 表示失败；失败时 MUST 返回 `sub_code` 字段，取值范围在 spec2.md 第二章定义的 1001~1099 / 1020~1029 / 3001~3099 三段枚举内。

#### Scenario: 成功响应
- **WHEN** 业务执行成功
- **THEN** 返回 `{ "code": 1, "msg": "success", "data": {...} }`，不返回 `sub_code`

#### Scenario: 业务失败响应
- **WHEN** 记录不存在
- **THEN** 返回 `{ "code": 0, "sub_code": 1001, "msg": "记录不存在", "data": null }`

#### Scenario: 参数非法
- **WHEN** device_id 格式不匹配 `^[A-F0-9]{16}$`
- **THEN** 返回 `sub_code=1002`，msg 提示具体参数错误

#### Scenario: 半径超限软提示
- **WHEN** 普通用户传入 radius=5000
- **THEN** 自动截断为 2000，code 仍为 1，msg 中提示截断信息，并在响应中可选返回 `sub_code=1008` 警告

### Requirement: JWT 双 Token 机制
系统 SHALL 实现 access_token（2 小时）+ refresh_token（30 天）双 Token 机制。

#### Scenario: 登录返回双 Token
- **WHEN** 用户登录成功
- **THEN** 响应 data 中包含 `access_token`、`refresh_token`、`expires_in`、`userId`、`isVip`、`vipExpiretime`、`deviceId`

#### Scenario: access_token 过期自动刷新
- **WHEN** access_token 过期，App 用 refresh_token + device_id 调用 `/api/user/refresh_token`
- **THEN** 校验 device_id 与 fa_user 表一致后签发新双 Token，旧 refresh_token 加入黑名单

#### Scenario: refresh_token 过期
- **WHEN** refresh_token 超过 30 天
- **THEN** 返回 `sub_code=1021`，App 跳转登录页

### Requirement: RSA + AES 混合加密传输
系统 SHALL 对所有非白名单接口的请求体/响应体进行 RSA-2048 + AES-128-CBC 混合加密，并使用 timestamp（±300 秒）+ nonce（Redis TTL 600 秒）防重放。

#### Scenario: 白名单接口明文访问
- **WHEN** 请求 `api/common/public_key`、`api/user/login`、`api/user/register`、`api/user/refresh_token`、`api/base_station_4g/import`、`api/base_station_5g/import`、`api/base_station_4g/export_template`、`api/base_station_5g/export_template`
- **THEN** 中间件直接放行，不加密

#### Scenario: 非白名单接口未加密
- **WHEN** 非白名单接口请求未携带 `enc_key`/`enc_data`
- **THEN** 返回 `sub_code=1005`（请求必须加密）

#### Scenario: timestamp 超出容差
- **WHEN** timestamp 与服务器时间差 > 300 秒
- **THEN** 返回 `sub_code=1024`

#### Scenario: nonce 重放
- **WHEN** nonce 在 Redis 中已存在
- **THEN** 返回 `sub_code=1025`

### Requirement: 设备绑定全链路校验
系统 SHALL 在登录、刷新 token、所有需鉴权接口中校验 device_id 一致性。

#### Scenario: 登录时自动绑定设备
- **WHEN** 账号未绑定设备（`device_id IS NULL`），登录请求携带合法 device_id
- **THEN** 登录成功并自动绑定该 device_id，写入 `device_bindtime`

#### Scenario: 设备绑定冲突
- **WHEN** 账号已绑定其他 device_id，新登录请求携带不同 device_id
- **THEN** 返回 `sub_code=1010`，提示先解绑

#### Scenario: token 跨设备使用
- **WHEN** JWT 中 device_id 与 fa_user 表绑定的 device_id 不一致
- **THEN** 返回 `sub_code=1026`，并将当前 token 加入黑名单

### Requirement: 4G/5G 基站地理范围查询
系统 SHALL 使用 MySQL 空间索引（`SPATIAL INDEX sp_geom`）实现毫秒级地理范围查询。

#### Scenario: 地理查询命中空间索引
- **WHEN** 普通用户传入 `lng=114.06&lat=22.54&radius=2000`
- **THEN** 使用 MBRContains 矩形预过滤 + ST_Distance_Sphere 精确过滤，毫秒级返回

#### Scenario: radius 自动截断
- **WHEN** 普通用户传入 radius=5000（超过 2000 上限）
- **THEN** 自动截断为 2000，返回结果中提示截断（`sub_code=1008`）

#### Scenario: 每日查询次数限制
- **WHEN** 普通用户当日查询次数超过 1000 次
- **THEN** 返回 `sub_code=1009`，引导升级 VIP

### Requirement: by_cell 单参数精确查询
系统 SHALL 使用 ECI（4G）/ NCI（5G）单参数查询服务小区，命中 `uk_eci` / `uk_nci` 唯一索引，并使用 Redis 缓存（24 小时 + 空标记 5 分钟穿透保护）。

#### Scenario: ECI 命中
- **WHEN** 请求 `/api/base_station_4g/by_cell?eci=107836889`
- **THEN** 先查 Redis `4g_cell:{eci}`，未命中查 DB（走唯一索引），返回单条基站数据并写缓存

#### Scenario: NCI 大数无精度丢失
- **WHEN** 请求 `/api/base_station_5g/by_cell?nci=68719476735`（36bit 边界值）
- **THEN** 后端按字符串接收，bccomp 校验范围，PDO 字符串参数自动转 bigint unsigned，返回正确数据

### Requirement: Excel 异步导入
系统 SHALL 使用 think-queue + Redis + OpenSpout 实现万级~百万级 Excel 流式导入，单用户并发锁、实时进度、失败明细、取消机制。

#### Scenario: 单用户并发限制
- **WHEN** 用户 A 已有进行中的导入任务，再次上传
- **THEN** 返回 `sub_code=3001`

#### Scenario: 失败明细可下载
- **WHEN** 导入完成后存在失败行
- **THEN** `import_result` 接口返回 `failFileUrl`，下载 Excel 含原始列 + "失败原因"列

#### Scenario: 文件内 ECI 重复视为失败
- **WHEN** 同一 Excel 文件内出现重复 ECI
- **THEN** 保留第一条，其余标记失败原因 `ECI重复(文件内)`

#### Scenario: 数据库已存在 ECI 覆盖更新
- **WHEN** 导入的 ECI 在数据库已存在
- **THEN** 通过 REPLACE INTO 覆盖更新，计入 `coveredCount`，不视为失败

### Requirement: 公共数据保护
系统 SHALL 保护 `user_id=0` 的公共工参数据，禁止前台用户修改/删除。

#### Scenario: 前台用户删除公共数据
- **WHEN** 前台用户调用 `/api/base_station_4g/delete` 传入 `user_id=0` 的记录 ID
- **THEN** 返回 `sub_code=1012`（无权操作他人/公共数据）

#### Scenario: 前台用户查询公共数据
- **WHEN** 前台用户调用 `/api/base_station_4g/list`
- **THEN** 返回结果包含公共数据（`user_id=0`）和自己的私有数据

### Requirement: 批量上传通用规范
系统 SHALL 对所有 `batch_upload` 接口统一执行：单次 ≤ 500 条、分批 200 条/事务、60 次/分钟限流、唯一索引去重。

#### Scenario: 单次超限
- **WHEN** 请求体数组长度 > 500
- **THEN** 返回 `sub_code=1007`

#### Scenario: 接口限流
- **WHEN** 同一用户 60 秒内请求 batch_upload 超过 60 次
- **THEN** 返回 `sub_code=1006`

#### Scenario: 重复上传去重
- **WHEN** 同一 user_id + local_id 已存在
- **THEN** 捕获 MySQL 1062 异常，返回已存在云端 id 到 `duplicates` 数组

## MODIFIED Requirements

### Requirement: FastAdmin 用户登录
**原有**：FastAdmin 原生 `api/user/login` 仅返回 userinfo。
**修改为**：登录请求必须传 `device_id`，登录响应 data 中扩展返回 `access_token`、`refresh_token`、`expires_in`、`isVip`、`vipExpiretime`、`deviceId`，JWT Payload 中携带 `user_id`、`username`、`is_vip`、`device_id`、`exp`。

### Requirement: FastAdmin 用户注册
**原有**：FastAdmin 原生 `api/user/register` 必须传 mobile + code。
**修改为**：支持仅 username + password 注册（mobile/code 可选），注册后自动登录返回双 Token，`isVip` 默认为 0。

## REMOVED Requirements

### Requirement: 数值字段转字符串返回
**Reason**：spec2.md 第十一章明确要求所有数值字段统一原生数字类型，避免 Gson 解析空字符串崩溃
**Migration**：Android DTO 中数值字段使用 `Int`/`Long`/`Double`/`Float` 原生类型；旧版本 App 升级前需先发布后端兼容版本（数值字段同时返回原生类型）

### Requirement: 双参数基站查询
**Reason**：spec2.md 第一章明确改为 ECI/NCI 单参数查询，Android 原生 API 直接返回 ECI/NCI，无需拆分
**Migration**：废弃 `by_cell?enbid=&cellid=` 双参数接口；Android `ApiService.get4gByCell` 改为单参数
