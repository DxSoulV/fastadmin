# Checklist

> 验证清单，对应 spec2.md 全部章节与 tasks.md 全部任务。
> 实现完成后逐项验证；不通过的项目必须创建新 task 修复后重新验证。

## 一、数据库（spec2.md 第三章）

- [ ] `fa_user` 表已扩展字段：`is_vip`/`vip_expiretime`/`device_id`/`device_bindtime`/`device_model`，类型与默认值符合 3.1 节
- [ ] `fa_base_station_4g` 表字段全部齐全（site_code/enbid/cellid/eci/pci/tac/earfcn/band/cover_type/lng/lat/geom/azimuth/mech_tilt/elec_tilt/ant_height/remark/status/createtime/updatetime）
- [ ] `fa_base_station_4g` 索引齐全：idx_enbid_cellid / idx_carrier / idx_region / idx_user_id / UNIQUE uk_eci / SPATIAL sp_geom
- [ ] `fa_base_station_5g` 表字段齐全（gnbid/cellid/nci/band/arfcn_ssb/gscn/arfcn/network_mode 等）
- [ ] `fa_base_station_5g` 中 `nci` 字段为 `bigint unsigned`（不是 int）
- [ ] `fa_base_station_5g` 索引齐全：idx_gnbid_cellid / idx_carrier / idx_region / idx_user_id / UNIQUE uk_nci / SPATIAL sp_geom
- [ ] `fa_speed_test_record` / `fa_gps_record` / `fa_signal_record` 三张表均有 UNIQUE idx_user_localid(user_id, local_id)
- [ ] `fa_operation_log` 索引齐全：idx_user_time / idx_module_action
- [ ] 所有业务表 `geom` 字段类型为 `point NOT NULL SRID 4326`
- [ ] 建表 SQL 文件已存放至约定位置（`application/admin/command/Install/network_optimization.sql` 或 spec 目录下 `migration.sql`）

## 二、统一响应与错误码（spec2.md 第二章）

- [ ] 所有 API 接口响应结构为 `{ code, msg, data }`
- [ ] 成功响应（code=1）不返回 sub_code
- [ ] 失败响应（code=0）必须返回 sub_code，取值在 1001~1099 / 1020~1029 / 3001~3099 范围
- [ ] HTTP 状态码统一为 200（除 401 用于触发 Token 刷新）
- [ ] 数值字段以原生数字类型返回（int/long/float/double），未转字符串
- [ ] 空值字段返回 null，不返回空字符串 ""

## 三、字段命名规范（spec2.md 第十一章）

- [ ] 数据库字段为 snake_case（enb_id_or_gnb_id / site_name / cell_id）
- [ ] API JSON 字段统一 camelCase（enbIdOrGnbId / siteName / cellId）
- [ ] `SnakeToCamel` 中间件递归转换所有响应字段（包括嵌套数组）
- [ ] `sub_code` 字段不被中间件转换为 subCode（保留原名供 Android `@SerializedName("sub_code")` 读取）

## 四、JWT 双 Token 机制（spec2.md 8.2 节）

- [ ] access_token 有效期 7200 秒（2 小时）
- [ ] refresh_token 有效期 2592000 秒（30 天）
- [ ] JWT Payload 包含 user_id / username / is_vip / device_id / exp
- [ ] JWT 不再使用 role 字段，权限差异基于 is_vip
- [ ] access_token 过期前 5 分钟可主动刷新（leeway=300）
- [ ] refresh_token 滚动刷新：每次刷新返回新 refresh_token，旧 token 加黑名单
- [ ] refresh_token 只能使用一次
- [ ] Token 黑名单 Redis key：`token_blacklist:access:{token}` / `token_blacklist:refresh:{token}` / `user_token_kick:{user_id}`

## 五、加密传输（spec2.md 8.1 节）

- [ ] RSA-2048 公钥分发接口 `GET /api/common/public_key` 不加密（白名单）
- [ ] AES-128-CBC + PKCS7Padding 加密业务数据
- [ ] 请求结构包含 enc_key / enc_data / timestamp / nonce 四个字段
- [ ] 响应结构包含 enc_data + sign（RSA 签名，可选）
- [ ] timestamp 容差 ±300 秒，超出返回 sub_code=1024
- [ ] nonce Redis key `nonce:{nonce}` TTL=600 秒，重复返回 sub_code=1025
- [ ] 加密白名单完整：public_key / login / register / refresh_token / import(4g/5g) / export_template(4g/5g)
- [ ] 非白名单接口未加密请求返回 sub_code=1005
- [ ] RSA 私钥配置在 `application/extra/encryption.php`，私钥不提交到代码仓库
- [ ] EncryptionMiddleware 中 $aesKey/$iv/$shouldEncryptResponse 已显式初始化（避免未定义错误）

## 六、设备绑定（spec2.md 3.1 / 8.3 节）

- [ ] device_id 格式正则 `^[A-F0-9]{16}$`
- [ ] 所有接收 device_id 的接口都执行正则校验，不通过返回 1002
- [ ] 登录时若账号未绑定设备自动绑定，相同设备幂等返回，不同设备返回 1010
- [ ] bindDevice 接口 device_id 冲突返回 1010，相同设备幂等成功不更新 bindtime
- [ ] unbindDevice 仅当前绑定设备可解绑，清空 device_id/device_model/device_bindtime
- [ ] 解绑后旧 token 请求业务接口返回 sub_code=1011
- [ ] DeviceCheckMiddleware 校验 JWT 中 device_id 与 fa_user 表绑定一致性，不一致返回 1026 并加黑名单
- [ ] bindDevice / unbindDevice / login / logout 均写入 operation_log
- [ ] device_id 不一致时将当前 token 加入黑名单

## 七、用户中心（spec2.md 4.1.1 节）

- [ ] `GET /api/user/profile` 返回 userId/username/nickname/avatar/mobile/email/isVip/vipExpiretime/deviceId/deviceModel/deviceBindtime/createtime/logintime/joinip
- [ ] `POST /api/user/profile_update` 支持修改 nickname/avatar/email
- [ ] `GET /api/user/vip_status` 返回 isVip/vipExpiretime/daysRemaining/radiusLimit/perPageLimit/dailyQueryLimit
- [ ] `POST /api/user/change_password` 修改成功后加入 user_token_kick 黑名单
- [ ] `POST /api/user/refresh_token` 校验 device_id 一致性，不一致返回 1026 并加 refresh_token 黑名单

## 八、4G/5G 基站查询（spec2.md 4.2 节）

- [ ] 4G list 接口支持 lng/lat/radius + site_name/eci/enbid/cellid/pci/carrier 组合查询
- [ ] 4G list 支持 fields 参数按需返回字段
- [ ] 4G list radius 自动截断：普通 ≤2000，VIP ≤5000，超出返回 sub_code=1008 警告
- [ ] 4G list 每日查询次数限制：普通 1000 次/天，VIP 无限制，超出返回 1009
- [ ] 4G list 使用 MBRContains + ST_Distance_Sphere 空间索引
- [ ] 4G byCell 命中 uk_eci 唯一索引
- [ ] 4G byCell Redis 缓存 key `4g_cell:{eci}` TTL=86400，空标记 TTL=300
- [ ] 4G byCell 未查到返回 sub_code=1001
- [ ] 5G list 同 4G，字段为 gnbid/cellid/nci
- [ ] 5G byCell 使用 NCI 字符串接收 + ctype_digit + bccomp 范围校验
- [ ] 5G byCell Redis 缓存 key `5g_cell:{nci}`
- [ ] 5G NCI 边界值 68719476735 全链路无精度丢失（PDO 字符串参数自动转 bigint unsigned）

## 九、4G/5G 工参管理（spec2.md 4.2.5 / 4.2.6 节）

- [ ] create 自动注入 user_id + 自动计算 eci（若未传）/ 校验一致性（若已传，不一致返回 1002）
- [ ] create 自动生成 geom = ST_SRID(POINT(lng, lat), 4326)
- [ ] create uk_eci / uk_nci 冲突返回 1003
- [ ] update 数据归属校验（user_id==0 或 != 当前登录ID 返回 1012）
- [ ] update user_id 字段不可修改
- [ ] update 自动更新 eci/geom，清理新旧 Redis 缓存
- [ ] delete 支持批量 ids 数组
- [ ] delete 数据归属校验，删除前查 eci 清理缓存
- [ ] myList 自动追加 user_id = 当前登录ID
- [ ] export 单次最多 10000 条，超出返回 1002
- [ ] exportTemplate 在加密白名单中
- [ ] 5G create 中 nci 由 bcmath 计算（bcadd(bcmul(gnbid, 4096), cellid)）
- [ ] 所有 create/update/delete 写入 operation_log

## 十、Excel 异步导入（spec2.md 4.2.5.1 / 4.2.6.1 / 6.5 节）

- [ ] import 接口 multipart/form-data 上传，最大 50MB
- [ ] import 单用户 Redis 锁 `import_lock:{user_id}`（4G/5G 共用同一把锁）
- [ ] import 接口立即返回 task_id（非阻塞，HTTP < 3s）
- [ ] import_status 读取 Redis `import_progress:{taskId}` 返回实时进度
- [ ] import_result 返回 failSummary + failFileUrl
- [ ] import_cancel 写入 Redis `import_cancel:{taskId}`，已导入数据不回滚
- [ ] 队列任务类使用 OpenSpout 流式读取（内存 < 50MB）
- [ ] 队列任务类 500 行/批 insertAll
- [ ] 文件内 ECI/NCI 重复标记失败（保留第一条）
- [ ] 数据库已存在 ECI/NCI 通过 REPLACE INTO 覆盖更新（coveredCount 计数）
- [ ] 批量失败降级为逐条插入
- [ ] 进度 Redis 保留 7 天（TTL=86400*7）
- [ ] 失败明细 Excel 包含原始列 + "失败原因"列
- [ ] 5G NCI 列字符串读取（禁止 intval），bcmath 计算
- [ ] 5G NCI 一致性校验使用 bccomp 而非 ==
- [ ] 5G GNBID ∈ [0, 16777215]，CELLID ∈ [0, 4095]，NCI ∈ [0, 68719476735]
- [ ] 队列任务完成后写入 operation_log（module=station_4g/station_5g, action=import）
- [ ] 队列任务异常时释放 import_lock
- [ ] think-queue 配置使用 Redis select=1（与缓存隔离）
- [ ] 队列名 `station_import`（4G/5G 共用，通过任务类名分发）
- [ ] `--tries 1` 不重试

## 十一、批量上传（spec2.md 4.3 / 4.4 / 4.5 节）

- [ ] batchUpload 单次 ≤ 500 条，超出返回 1007
- [ ] batchUpload 200 条/批事务 insertAll
- [ ] batchUpload 同一用户 60 秒内 ≤ 60 次，超出返回 1006（Redis `rate_limit:batch_upload:{user_id}`）
- [ ] batchUpload 唯一索引去重：捕获 MySQL 1062 异常，返回已存在云端 id 到 duplicates 数组
- [ ] batchUpload 响应结构 `{ uploaded, ids, duplicates }`
- [ ] user_id 从 Token 解析自动注入，请求体无需 user_id
- [ ] SpeedTestRecord / GpsRecord / SignalRecord 三套 batchUpload 接口均实现
- [ ] SignalRecord batchUpload 字段包含 slot（卡槽）

## 十二、记录管理（spec2.md 4.6 / 4.7 / 4.8 节）

- [ ] SpeedTestRecord myList / detail / delete / export 接口完整
- [ ] SpeedTestRecord delete 支持批量 ids
- [ ] SpeedTestRecord export 限制 10000 条
- [ ] GpsRecord myList / detail / update / delete / export 接口完整
- [ ] GpsRecord update 仅能修改 address_name/remark
- [ ] SignalRecord myList / delete / clear / export 接口完整
- [ ] SignalRecord clear 按 before_time 清空，不传清空全部
- [ ] 所有 delete/clear/update 数据归属校验 + 写 operation_log

## 十三、操作日志（spec2.md 4.9 节）

- [ ] `GET /api/operation_log/my_list` 自动追加 user_id
- [ ] 支持 module/action/start_time/end_time 筛选
- [ ] 默认按 id DESC 排序
- [ ] `GET /api/operation_log/detail` 单条详情校验 user_id 一致
- [ ] 所有 create/update/delete/bind/unbind/login/logout/import/export 操作自动写入日志

## 十四、中间件层（spec2.md 8.1 / 8.2 / 8.3 节）

- [ ] `application/api/middleware.php` 注册顺序：SnakeToCamel → Encryption → Token → DeviceCheck
- [ ] SnakeToCamel 保留 sub_code 字段名不变
- [ ] EncryptionMiddleware 白名单完整
- [ ] EncryptionMiddleware 显式初始化 $aesKey/$iv/$shouldEncryptResponse
- [ ] TokenMiddleware 解析 Authorization Bearer token，验签，注入 jwtPayload 到 request
- [ ] TokenMiddleware 校验 access_token 黑名单，命中返回 1022
- [ ] DeviceCheckMiddleware 校验 JWT device_id 与 fa_user 表一致性
- [ ] DeviceCheckMiddleware 注入 request.userId / request.deviceId

## 十五、后台管理（spec2.md 6.1 节）

- [ ] 后台菜单：4G 基站库 / 5G 基站库 / 测速记录 / GPS 打点 / 信号采集 / 操作日志 / 用户管理
- [ ] 控制器：basestation4g / basestation5g / speedtestrecord / gpsrecord / signalrecord / operationlog
- [ ] 4G/5G 后台支持 Excel 批量导入
- [ ] 测速记录 / GPS 打点 / 信号采集 后台为只读
- [ ] 操作日志后台只读查看所有用户
- [ ] 用户管理界面展示 VIP 状态 + 设备绑定信息

## 十六、路由与配置（spec2.md 6.2 / 10 节）

- [ ] 所有 API 路由前缀 `/api/`
- [ ] 公开接口（login/register/public_key/refresh_token）不经过 Token/DeviceCheck 中间件
- [ ] 鉴权接口经过全部 4 个中间件
- [ ] `application/extra/queue.php` Redis select=1
- [ ] `application/extra/encryption.php` RSA 密钥配置
- [ ] `application/extra/jwt.php` access_token_ttl=7200, refresh_token_ttl=2592000, leeway=300
- [ ] PHP 扩展 bcmath/openssl/redis/pdo_mysql 已启用
- [ ] Composer 包 topthink/think-queue / openspout/openspout / firebase/php-jwt 已安装

## 十七、验收测试（spec2.md 第九节）

- [ ] 9.1.1 测速记录上传去重通过
- [ ] 9.1.2 4G 地理范围查询返回数量 > 0
- [ ] 9.1.3 4G by_cell ECI=107836889 返回正确经纬度
- [ ] 9.1.4 5G by_cell NCI=68719476735 返回正确数据（bigint 无溢出）
- [ ] 9.1.5 未登录访问返回 1005
- [ ] 9.1.6 加密校验：未加密返回 1005、timestamp 偏差>300 返回 1024、nonce 重放返回 1025
- [ ] 9.1.7 device_id 校验：格式错返回 1002、跨设备 token 返回 1026、解绑后旧 token 返回 1011
- [ ] 9.1.8 公共数据保护：删除 user_id=0 记录返回 1012
- [ ] 9.1.9 4G 异步导入基本流程：100 条数据成功导入，geom/eci 正确
- [ ] 9.1.10 4G 异步导入错误数据跳过：18 条失败，失败原因正确
- [ ] 9.1.11 4G 异步导入覆盖更新：coveredCount=50，原记录保持不变
- [ ] 9.1.12 单用户并发控制：第二个请求返回 3001
- [ ] 9.1.13 异步导入取消任务：status=cancelled，已导入批次保留
- [ ] 9.1.14 5G NCI 边界值 68719476735 数据库存储正确无截断

## 十八、前后端联调（spec2.md 9.2 节）

- [ ] 9.2.1 测速记录批量同步 + App synced=true
- [ ] 9.2.2 地图页切换位置触发 4G/5G 加载 + 服务小区拉线显示
- [ ] 9.2.3 双卡 slot 切换拉线绘制
- [ ] 9.2.4 设备绑定链路：A 登录 → B 冲突 → A 解绑 → B 登录 → A 旧 token 返回 1026
- [ ] 9.2.5 token 刷新链路：access_token 过期 → refresh_token+device_id 刷新 → 新 token device_id 一致
- [ ] 9.2.6 异步导入 UI 链路：上传 → 进度条 → 完成统计 → 下载失败明细 → 修正重传成功
