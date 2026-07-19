# Tasks

> 按 spec2.md 第六节"FastAdmin 后端实现清单"与各章节依赖关系，按以下顺序开发。
> 每个任务完成后必须勾选对应方框；多个无依赖任务可并行。

## 阶段一：基础设施与配置（必须最先完成，其他任务依赖）

- [x] Task 1: 创建数据库 SQL 迁移脚本
  - [x] SubTask 1.1: 编写 `fa_user` 扩展字段 SQL（is_vip / vip_expiretime / device_id / device_bindtime / device_model）
  - [x] SubTask 1.2: 编写 `fa_base_station_4g` 建表 SQL（含 idx_enbid_cellid / idx_carrier / idx_region / idx_user_id / UNIQUE uk_eci / SPATIAL sp_geom 索引）
  - [x] SubTask 1.3: 编写 `fa_base_station_5g` 建表 SQL（含 uk_nci / sp_geom，nci 字段为 bigint unsigned）
  - [x] SubTask 1.4: 编写 `fa_speed_test_record` / `fa_gps_record` / `fa_signal_record` 建表 SQL（均含 UNIQUE idx_user_localid）
  - [x] SubTask 1.5: 编写 `fa_operation_log` 建表 SQL（idx_user_time / idx_module_action）
  - [x] SubTask 1.6: 将 SQL 文件统一存放到 `application/admin/command/Install/network_optimization.sql` 或 `.trae/specs/network-optimization-backend/migration.sql`

- [x] Task 2: 新增 6 个 Model 类（`application/common/model/`）
  - [x] SubTask 2.1: `BaseStation4g.php`（含 eci 自动计算 + geom 同步的 mutator）
  - [x] SubTask 2.2: `BaseStation5g.php`（含 nci 字符串处理 + bcmath 计算）
  - [x] SubTask 2.3: `SpeedTestRecord.php`
  - [x] SubTask 2.4: `GpsRecord.php`
  - [x] SubTask 2.5: `SignalRecord.php`
  - [x] SubTask 2.6: `OperationLog.php`
  - [x] SubTask 2.7: 扩展 `User.php` Model（新增 isVip/vipExpiretime/deviceId/deviceModel/deviceBindtime 字段访问器）

- [x] Task 3: 公共库与 Trait（`application/common/library/`）
  - [x] SubTask 3.1: 新建 `ApiResponse.php`（统一 success/error 方法，支持 sub_code 参数）
  - [x] SubTask 3.2: 新建 `OperationLogTrait.php`（recordAction 方法，自动注入 user_id/device_id/ip/user_agent）
  - [x] SubTask 3.3: 新建 `VipPolicy.php`（VIP 状态判定 + radius/limit/dailyQuery 限额计算）
  - [x] SubTask 3.4: 新建 `RedisCache.php`（封装 by_cell 缓存读写 + 穿透保护 + 限流计数）

- [x] Task 4: 配置文件
  - [x] SubTask 4.1: `application/extra/queue.php`（Redis 驱动，select=1，队列名 station_import）
  - [x] SubTask 4.2: `application/extra/encryption.php`（RSA 私钥/公钥配置占位，从环境变量读取）
  - [x] SubTask 4.3: `application/extra/jwt.php`（access_token_ttl=7200, refresh_token_ttl=2592000, leeway=300, secret）
  - [x] SubTask 4.4: 修改 `application/api/config.php`（注册中间件别名、缓存配置、加密白名单）
  - [x] SubTask 4.5: 修改 `application/api/middleware.php` 注册 4 个中间件（顺序：SnakeToCamel → Encryption → Token → DeviceCheck）

- [x] Task 5: 安装 Composer 依赖
  - [x] SubTask 5.1: `composer require topthink/think-queue`
  - [x] SubTask 5.2: `composer require openspout/openspout`
  - [x] SubTask 5.3: `composer require firebase/php-jwt`
  - [x] SubTask 5.4: 验证 PHP 扩展 `bcmath`/`openssl`/`redis`/`pdo_mysql` 已启用

## 阶段二：中间件层（依赖阶段一）

- [x] Task 6: 实现 4 个中间件（`application/api/middleware/`）
  - [x] SubTask 6.1: `SnakeToCamel.php`（响应字段递归转换 snake_case → camelCase，保留 sub_code）
  - [x] SubTask 6.2: `EncryptionMiddleware.php`（RSA 解密 AES key+IV → AES 解密请求体 → 业务执行 → AES 加密响应 + RSA 签名；timestamp±300 校验；nonce Redis TTL=600 防重放；白名单放行）
  - [x] SubTask 6.3: `TokenMiddleware.php`（解析 Authorization Header，JWT 验签，校验 access_token 黑名单，注入 jwtPayload 到 request）
  - [x] SubTask 6.4: `DeviceCheckMiddleware.php`（校验 JWT 中 device_id 格式 + 与 fa_user 表绑定一致性，注入 request.userId / request.deviceId）

- [x] Task 7: JWT 工具类（`application/common/library/Jwt.php`）
  - [x] SubTask 7.1: 实现 `issueAccessToken($userId, $username, $isVip, $deviceId)` 返回 2 小时有效期 token
  - [x] SubTask 7.2: 实现 `issueRefreshToken($userId, $username, $isVip, $deviceId)` 返回 30 天有效期 token
  - [x] SubTask 7.3: 实现 `verify($token)` 解析并校验签名/过期
  - [x] SubTask 7.4: 实现 `addToBlacklist($token, $type, $ttl)`（Redis 写入 `token_blacklist:access:{token}` 或 `:refresh:{token}`）
  - [x] SubTask 7.5: 实现 `isBlacklisted($token, $type)`

## 阶段三：用户认证与设备绑定（依赖阶段二）

- [x] Task 8: 扩展 `application/api/controller/User.php`
  - [x] SubTask 8.1: 改造 `login()` — 接收 username/password/device_id，device_id 正则校验 `^[A-F0-9]{16}$`，自动绑定/冲突检测，返回双 Token + isVip/vipExpiretime/deviceId
  - [x] SubTask 8.2: 改造 `register()` — username/password/nickname 可选 mobile/code，注册成功自动登录返回双 Token
  - [x] SubTask 8.3: 新增 `profile()` — GET 返回用户信息（含 VIP/设备字段）
  - [x] SubTask 8.4: 新增 `profileUpdate()` — POST 修改 nickname/avatar/email
  - [x] SubTask 8.5: 新增 `bindDevice()` — device_id 校验 + 冲突检测（sub_code=1010）+ 写日志
  - [x] SubTask 8.6: 新增 `unbindDevice()` — 校验当前绑定一致 + 清空 device_id/device_model/device_bindtime + 写日志 + token 加黑名单
  - [x] SubTask 8.7: 新增 `vipStatus()` — 返回 isVip/vipExpiretime/daysRemaining/radiusLimit/perPageLimit/dailyQueryLimit
  - [x] SubTask 8.8: 新增 `changePassword()` — 校验旧密码 + 修改 + 加入 user_token_kick 黑名单
  - [x] SubTask 8.9: 新增 `refreshToken()` — 校验 refresh_token + device_id 一致性 + 签发新双 Token + 旧 refresh_token 加黑名单
  - [x] SubTask 8.10: 改造 `logout()` — 将 access_token + refresh_token 加入黑名单

- [x] Task 9: 扩展 `application/api/controller/Common.php`
  - [x] SubTask 9.1: 新增 `publicKey()` — GET 返回 RSA 公钥 + key_id + expire_time（白名单，不加密）

## 阶段四：基站工参模块（依赖阶段二、三）

- [x] Task 10: 实现 `application/api/controller/BaseStation4g.php`
  - [x] SubTask 10.1: `list()` — 地理查询（MBRContains + ST_Distance_Sphere）+ 关键字筛选 + VIP radius/limit 截断 + 每日查询次数限制 + fields 按需返回
  - [x] SubTask 10.2: `byCell()` — ECI 单参数查询，Redis 缓存 `4g_cell:{eci}`（24h）+ 空标记（5min）穿透保护
  - [x] SubTask 10.3: `create()` — 自动注入 user_id + eci 自动计算/校验 + geom 自动生成 + uk_eci 冲突返回 1003 + 写日志
  - [x] SubTask 10.4: `update()` — 数据归属校验（user_id != 0 且 == 当前登录ID，否则 1012）+ 自动更新 eci/geom + 清理新旧 Redis 缓存 + 写日志
  - [Task 10.5]: `delete()` — 数据归属校验 + 批量支持 + 删除前查 eci 清理缓存 + 写日志
  - [x] SubTask 10.5: `myList()` — 自动追加 user_id = 当前登录ID
  - [x] SubTask 10.6: `import()` — multipart 上传 + 单用户 Redis 锁 import_lock:{user_id} + 文件大小 50MB 校验 + 推入 think-queue + 立即返回 task_id
  - [x] SubTask 10.7: `importStatus()` — 读取 Redis `import_progress:{taskId}`
  - [x] SubTask 10.8: `importResult()` — 读取完成状态 + failFileUrl
  - [x] SubTask 10.9: `importCancel()` — 校验 task 归属 + 写入 Redis `import_cancel:{taskId}`
  - [x] SubTask 10.10: `exportTemplate()` — 返回空白 4G 导入模板 Excel（白名单）

- [x] Task 11: 实现 `application/api/controller/BaseStation5g.php`
  - [x] SubTask 11.1: `list()` — 同 4G，nci 字段改用字符串接收
  - [x] SubTask 11.2: `byCell()` — NCI 字符串接收 + ctype_digit + bccomp 范围校验 + Redis 缓存 `5g_cell:{nci}`
  - [x] SubTask 11.3: `create()` — nci 由 bcmath 计算（bcadd/bcmul）+ 校验一致性 + geom 生成 + uk_nci 冲突 1003
  - [x] SubTask 11.4: `update()` / `delete()` / `myList()` — 同 4G，去重字段为 nci
  - [x] SubTask 11.5: `import()` / `importStatus()` / `importResult()` / `importCancel()` / `exportTemplate()` — 同 4G，task_id 前缀 `import_5g_`，文件目录 `runtime/import_station_5g/`

- [x] Task 12: 实现异步导入队列任务类（`application/api/queue/`）
  - [x] SubTask 12.1: `Station4gImport.php` — fire() 流式读取 OpenSpout + 行级校验（validateRow）+ mapRowToStation（按 6.4 节字段索引）+ insertBatch（文件内 ECI 去重 + REPLACE INTO + 逐条降级）+ 实时进度更新 + 取消标记检查 + writeFailFile + 操作日志写入 + import_lock 释放
  - [x] SubTask 12.2: `Station5gImport.php` — 同 4G，NCI 全程字符串处理（禁止 intval），bcmath 计算，bccomp 一致性校验，缓存 key `5g_cell:{nci}`
  - [x] SubTask 12.3: 编写启动脚本/Supervisor 配置示例 `php think queue:work --queue station_import --tries 1`

## 阶段五：业务记录模块（依赖阶段二、三，可与阶段四部分并行）

- [x] Task 13: 实现 `application/api/controller/SpeedTestRecord.php`
  - [x] SubTask 13.1: `batchUpload()` — 通用批量规范（≤500 条、200 条/批事务、60次/分钟限流、唯一索引去重）
  - [x] SubTask 13.2: `list()` — 分页 + 时间范围筛选
  - [x] SubTask 13.3: `myList()` — 自动追加 user_id
  - [x] SubTask 13.4: `detail()` — 单条详情
  - [x] SubTask 13.5: `delete()` — 批量 + 数据归属校验 + 写日志
  - [x] SubTask 13.6: `export()` — 时间范围导出 Excel，>10000 条返回 1002 + 写日志

- [x] Task 14: 实现 `application/api/controller/GpsRecord.php`
  - [x] SubTask 14.1: `batchUpload()` — 通用批量规范
  - [x] SubTask 14.2: `list()` / `myList()` / `detail()` / `update()` / `delete()` / `export()`
  - [x] SubTask 14.3: update/delete 数据归属校验 + 写日志

- [x] Task 15: 实现 `application/api/controller/SignalRecord.php`
  - [x] SubTask 15.1: `batchUpload()` — 通用批量规范
  - [x] SubTask 15.2: `list()` / `myList()`
  - [x] SubTask 15.3: `delete()` — 批量 + 写日志
  - [x] SubTask 15.4: `clear()` — 按 before_time 清空 + 写日志
  - [x] SubTask 15.5: `export()`

- [x] Task 16: 实现 `application/api/controller/OperationLog.php`
  - [x] SubTask 16.1: `myList()` — 自动追加 user_id + module/action/时间筛选
  - [x] SubTask 16.2: `detail()` — 单条详情，校验 user_id 一致

## 阶段六：路由注册与后台管理（依赖前面所有阶段）

- [x] Task 17: 路由注册
  - [x] SubTask 17.1: 在 `application/route.php` 或 `application/api/route.php` 注册所有新接口路由（按 spec2.md 第四节路径）
  - [x] SubTask 17.2: 配置中间件分组（公开组：login/register/public_key/refresh_token；鉴权组：其余接口）

- [x] Task 18: FastAdmin 后台 CRUD
  - [x] SubTask 18.1: 执行 `php think crud -t base_station_4g -c basestation4g` 生成 4G 后台
  - [x] SubTask 18.2: 执行 `php think crud -t base_station_5g -c basestation5g` 生成 5G 后台
  - [x] SubTask 18.3: 执行 `php think crud -t speed_test_record -c speedtestrecord`
  - [x] SubTask 18.4: 执行 `php think crud -t gps_record -c gpsrecord`
  - [x] SubTask 18.5: 执行 `php think crud -t signal_record -c signalrecord`
  - [x] SubTask 18.6: 执行 `php think crud -t operation_log -c operationlog`
  - [x] SubTask 18.7: 执行 `php think menu -c basestation4g` 等生成后台菜单
  - [x] SubTask 18.8: 在后台用户管理界面增加 VIP 状态/设备绑定字段展示

## 阶段七：验证测试（依赖全部完成）

- [x] Task 19: 验证测试用例（按 spec2.md 第九节）
  - [x] SubTask 19.1: 测速记录上传去重（9.1.1）
  - [x] SubTask 19.2: 4G 地理范围查询（9.1.2）
  - [x] SubTask 19.3: 4G by_cell ECI 查询（9.1.3）
  - [x] SubTask 19.4: 5G by_cell NCI 边界值 68719476735（9.1.4，验证 bigint 无溢出）
  - [x] SubTask 19.5: 未登录访问返回 1005（9.1.5）
  - [x] SubTask 19.6: 加密校验（9.1.6）— 未加密返回 1005、timestamp 偏差>300 返回 1024、nonce 重放返回 1025
  - [x] SubTask 19.7: device_id 校验（9.1.7）— 格式非 16 位大写十六进制返回 1002、跨设备 token 返回 1026、解绑后旧 token 返回 1011
  - [x] SubTask 19.8: 公共数据保护（9.1.8）— 删除 user_id=0 记录返回 1012
  - [x] SubTask 19.9: 4G 异步导入基本流程（9.1.9）
  - [x] SubTask 19.10: 4G 异步导入错误数据跳过（9.1.10）
  - [x] SubTask 19.11: 4G 异步导入覆盖更新（9.1.11）
  - [x] SubTask 19.12: 单用户并发控制返回 3001（9.1.12）
  - [x] SubTask 19.13: 异步导入取消任务（9.1.13）
  - [x] SubTask 19.14: 5G NCI 边界值精度验证（9.1.14）

# Task Dependencies

- Task 2 依赖 Task 1（Model 需要表存在）
- Task 3 依赖 Task 2（Trait 操作 Model）
- Task 4 / Task 5 与 Task 2/3 可并行
- Task 6 依赖 Task 4 / Task 5（中间件需要配置和依赖）
- Task 7 依赖 Task 4 / Task 5（JWT 需要 firebase/php-jwt）
- Task 8 依赖 Task 6 / Task 7
- Task 9 依赖 Task 4（白名单配置）
- Task 10 / Task 11 依赖 Task 6 / Task 7 / Task 8
- Task 12 依赖 Task 4 / Task 5（队列依赖）+ Task 10 / Task 11（被控制器调用）
- Task 13 / Task 14 / Task 15 / Task 16 依赖 Task 6 / Task 7 / Task 8，可与 Task 10/11/12 并行
- Task 17 依赖前面所有 API 控制器
- Task 18 依赖 Task 1（表存在）
- Task 19 依赖全部完成
