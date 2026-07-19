# 网优随心 - FastAdmin 后端开发规格书（spec2）

> 本文档基于 `.trae/specs/develop-network-optimization-app/spec.md` 与现有 Android 代码整合而成，
> 用于指导 Agent 基于 FastAdmin（PHP/ThinkPHP 5.1）开发 Web 后端，确保前后端接口字段一致对接。
> 所有 API 字段名均与 Android 端 Room Entity / DTO 严格对齐。

---

## 一、项目背景

应用为面向网优工程师的 Android 工具，需配套 FastAdmin 后端实现：
1. 用户登录/注册（复用 FastAdmin `fa_user` 表）
2. 4G/5G 基站工参查询（按地理范围分页）
3. 测速记录、卫星打点记录、信号采集记录的云端双向同步
4. **基站拉线功能**：根据当前占用小区的 **ECI**（4G）/ **NCI**（5G）查询对应基站工参，供 App 绘制"当前位置 → 服务小区"连线

### 小区标识方案说明（ECI/NCI 单参数查询）

> **设计决策**：使用 **ECI/NCI 单参数**查询，而非 ENBID+CELLID 双参数。

| 网络 | 标识 | 计算公式 | 类型 | 取值范围 |
|------|------|----------|------|----------|
| 4G LTE | **ECI** | `ENBID × 256 + CellID`（28 bit） | int unsigned | 0 ~ 268,435,455 |
| 5G NR | **NCI** | `GNBID × 4096 + CellID`（36 bit） | bigint unsigned | 0 ~ 68,719,476,735 |

**为何采用 ECI/NCI**：
1. **Android 原生 API 直接返回**：`CellIdentityLte.getCi()` → ECI，`CellIdentityNr.getNci()` → NCI，无需客户端拆分计算
2. **单参数查询更简洁**：`by_cell?eci=268435455` vs `by_cell?enbid=1048575&cellid=255`
3. **全球唯一标识**：ECI/NCI 是 3GPP 标准定义的小区全球标识，无歧义
4. **Redis 缓存 key 简化**：`4g_cell:{eci}` vs `4g_cell:{enbid}_{cellid}`
5. **避免拆分公式错误**：当前 App 代码需反向计算 `enbid = ci / 256`，新增 ECI 字段后直接存储，零计算成本

**数据冗余策略**：在 4G/5G 工参表中保留 `enbid`/`cellid`/`gnbid` 原始字段（便于后台筛选和维护），同时新增 `eci`/`nci` 冗余字段并建立唯一索引，导入数据时自动计算填充。

## 二、技术栈

- **后端框架**：FastAdmin 1.x（基于 ThinkPHP 5.1）
- **数据库**：MySQL 5.7+ / 8.0
- **缓存**：Redis（用于 `by_cell` 查询缓存 + 接口限流 + Token 黑名单）
- **认证**：FastAdmin 内置 JWT Token（双 Token 机制：access_token + refresh_token）
- **加密传输**：RSA + AES 混合加密（请求体/响应体非对称加密）
- **接口前缀**：`/api/`
- **响应格式**（统一）：
  ```json
  { "code": 1, "msg": "success", "data": {} }
  ```
  - `code = 1` 成功；`code = 0` 失败
  - 失败时**必须返回** `sub_code` 细分业务错误码，便于 App 精准提示：
    ```json
    { "code": 0, "sub_code": 1001, "msg": "ENBID+CELLID 基站不存在", "data": null }
    ```
  - 分页接口 `data` 为 `{ total, per_page, current_page, data: [] }`

#### ApiResponse 统一响应结构定义

**后端 PHP 返回结构**（所有接口统一）：
```php
// 成功
['code' => 1, 'msg' => 'success', 'data' => $data]
// 失败（必须包含 sub_code）
['code' => 0, 'sub_code' => 1001, 'msg' => '...', 'data' => null]
```

**Android 端 ApiResponse data class 定义**（App 需配套修改，新增 `subCode` 字段）：
```kotlin
data class ApiResponse<T>(
    val code: Int,           // 1 表示成功，0 表示失败
    val subCode: Int? = null, // 失败时返回的业务错误码（成功时为 null）
    val msg: String,
    val data: T? = null
) {
    fun isSuccess(): Boolean = code == 1
}
```

> **⚠️ 前后端一致性要求**：
> - 后端 JSON 字段名为 `sub_code`（snake_case），Android 端使用 `@SerializedName("sub_code")` 或 Gson 全局配置 snake_case 转换
> - App 当前版本 `ApiResponse` 仅有 `code/msg/data`，**必须新增 `subCode` 字段** 以支持精准错误提示
> - App 业务层通过 `response.subCode` 区分错误类型（如 1020 自动刷新 token、1010 提示设备绑定冲突等）

#### 标准 sub_code 错误码枚举（全文统一，单一来源）

> 以下错误码为全文唯一定义，其他章节引用本表，不得重复定义。

**一、业务错误（1001~1099）**

| sub_code | 含义 | 触发场景 | 客户端处理 |
|----------|------|----------|-----------|
| 1001 | 记录不存在 | `by_cell` 查询无结果、CRUD 操作目标记录不存在 | 提示"数据不存在" |
| 1002 | 参数非法 | 必填参数缺失、类型错误、正则校验不通过、参数范围越界（NCI 超 36bit 等）、业务一致性校验失败（eci ≠ enbid×256+cellid） | 提示具体参数错误 |
| 1003 | 数据重复 | 唯一索引冲突（同 user_id+local_id 已存在） | 提示"数据已存在" |
| 1004 | VIP 权限不足 | 普通用户访问 VIP 专属功能（如 radius > 2000m） | 引导升级 VIP |
| 1005 | 未登录 / Token 无效 | Token 不存在、格式错误、验签失败、用户不存在或已禁用 | 跳登录页 |
| 1006 | 接口限流 | 超过接口调用频率限制（如批量上传 60 次/分钟） | 提示"操作过于频繁，请稍后再试" |
| 1007 | 批量超限 | 单次上传数组 > 500 条 | 提示"单次最多 500 条" |
| 1008 | 半径超限 | radius 不在 [500, 5000] 区间，已自动截断（code 仍为 1，仅提示） | 无需处理 |
| 1009 | 查询次数超限 | 普通用户当日查询次数超 1000 次 | 引导升级 VIP 或次日重试 |
| 1010 | 设备绑定冲突 | 账号已绑定其他设备，需先解绑 | 提示"账号已在其他设备登录，请先解绑" |
| 1011 | 设备未绑定 | 当前账号未绑定设备，拒绝操作 | 跳重新登录 |
| 1012 | 无权操作他人/公共数据 | 修改/删除工参时 `user_id` 不匹配（公共数据 user_id=0 或属于其他用户） | 提示"无权操作" |
| 1099 | 服务器内部错误 | 未捕获异常 | 提示"服务异常，请稍后重试" |

**二、Token 与设备安全错误（1020~1029）**

| sub_code | 含义 | 触发场景 | 客户端处理 |
|----------|------|----------|-----------|
| 1020 | access_token 已过期 | Token 过期 | 自动用 refresh_token 刷新 |
| 1021 | refresh_token 已过期 | 刷新令牌过期 | 跳登录页，提示重新登录 |
| 1022 | Token 已注销 | Token 已被加入黑名单（登出/修改密码/设备切换） | 跳登录页 |
| 1023 | 被挤下线 | 其他设备登录，当前会话失效 | 弹窗提示，跳登录页 |
| 1024 | 请求已过期 | timestamp 与服务端时间差超过 ±300 秒 | 同步设备时间 |
| 1025 | 重复请求 | nonce 在 Redis 中已存在 | 提示"请勿重复提交" |
| 1026 | 设备 ID 不一致 | 上传/刷新 token 时 device_id 与登录时不一致 | 跳登录页，提示重新登录 |

**三、异步任务错误（3001~3099）**

| sub_code | 含义 | 触发场景 | 客户端处理 |
|----------|------|----------|-----------|
| 3001 | 异步任务并发限制 | 同一用户已有进行中的导入任务（Redis 锁 `import_lock:{user_id}`） | 提示"当前有导入任务进行中，请等待完成" |
| 3002 | 异步任务不存在 | 查询进度/结果时 task_id 不存在或已过期 | 提示"任务不存在或已过期" |

> **错误码使用规范**：
> - 成功响应（`code=1`）不返回 `sub_code`
> - 失败响应（`code=0`）**必须**返回 `sub_code`，且 `sub_code` 必须在上表枚举范围内
> - HTTP 状态码统一为 200（除 401 用于触发 Token 刷新流程），业务错误通过 `sub_code` 区分
> - `1008` 半径超限为"软提示"，`code` 仍为 1，数据正常返回，仅在 `msg` 中提示截断

---

## 三、数据库表设计

> 所有业务表前缀 `fa_`（FastAdmin 约定）。除 `fa_user` 外，新增 6 张业务表（含日志表）。

### 3.1 `fa_user`（复用 FastAdmin 内置 + 扩展字段）

FastAdmin 内置字段：`id, username, nickname, password, salt, token, email, mobile, avatar, ...`。

**扩展字段**（通过 FastAdmin 后台「字段管理」或 SQL 添加到 `fa_user` 表）：

| 字段 | 类型 | 说明 |
|------|------|------|
| is_vip | tinyint(1) DEFAULT 0 | VIP 标识：0=普通用户，1=VIP 用户 |
| vip_expiretime | int unsigned DEFAULT 0 | VIP 到期时间戳（秒级，0=永久/未开通） |
| device_id | varchar(64) NULL | 绑定的设备唯一标识（格式：16 位大写十六进制，如 `F98C74A0F605A9A5`） |
| device_bindtime | int unsigned DEFAULT 0 | 设备绑定时间戳（秒级） |
| device_model | varchar(64) NULL | 设备型号（如 `Xiaomi/Redmi K40 Pro`） |

> **device_id 格式约束（与 Android `DeviceIdGenerator` 一致）**：
> - 算法：`SHA-256(ANDROID_ID + "|" + 厂商|型号|主板|品牌|设备|产品|硬件).take(16).uppercase()`
> - 长度：固定 16 字符
> - 字符集：`[A-F0-9]`（大写十六进制）
> - 正则：`^[A-F0-9]{16}$`
> - 性质：同一签名应用卸载/重装保持一致，OTA 升级后保持稳定（极端情况下 ANDROID_ID 重置，硬件信息仍可识别）
>
> **后端校验规则**：所有接收 device_id 参数的接口必须执行正则校验 `^[A-F0-9]{16}$`，不符合返回 `sub_code=1002`（参数非法）。

> **VIP 权限差异**：
> - 普通用户：基站查询半径 ≤ 2000m，每页 ≤ 100 条，单日查询次数限制 1000 次
> - VIP 用户：基站查询半径 ≤ 5000m，每页 ≤ 500 条，无查询次数限制
>
> **设备绑定规则**：一个账号同时只能绑定一台设备，换机登录需先解绑或在 App 中重新绑定。

### 3.2 `fa_base_station_4g`（4G 工参表）

| 字段 | 类型 | 说明 |
|------|------|------|
| id | bigint unsigned PK AI | 主键 |
| user_id | int unsigned DEFAULT 0 | 上传用户 ID（0=系统导入的公共数据） |
| site_code | varchar(64) | 站址编号 |
| site_name | varchar(128) | 站址名 |
| cell_name | varchar(128) | 小区名 |
| carrier | varchar(16) | 运营商（移动/联通/电信，或 00/01/11 标识） |
| province | varchar(32) | 省 |
| city | varchar(32) | 市 |
| district | varchar(32) | 区 |
| enbid | int unsigned | ENBID（便于后台筛选，= eci / 256） |
| cellid | int unsigned | CELLID（便于后台筛选，= eci % 256） |
| eci | int unsigned | **ECI = ENBID×256 + CellID**（28bit 全球小区标识，用于 by_cell 查询） |
| pci | int | PCI |
| tac | int | TAC |
| earfcn | int | EARFCN |
| band | varchar(16) | BAND（如 B1/B3/B5） |
| bandwidth | varchar(16) | 带宽（如 20M） |
| cover_type | varchar(16) | 覆盖类型（宏站/室分） |
| lng | decimal(10,6) | 经度（WGS84） |
| lat | decimal(10,6) | 纬度（WGS84） |
| geom | point NOT NULL SRID 4326 | 空间坐标点（用于空间索引，lng/lat 同步更新） |
| azimuth | decimal(6,2) | 方位角（°） |
| mech_tilt | decimal(6,2) | 机械倾角 |
| elec_tilt | decimal(6,2) | 电子倾角 |
| ant_height | decimal(6,2) | 天线挂高（m） |
| remark | text NULL | 备注 |
| status | enum('normal','hidden') | FastAdmin 标准字段 |
| createtime | int unsigned | 创建时间戳（秒级） |
| updatetime | int unsigned | 更新时间戳（秒级） |

**索引**：
- `idx_enbid_cellid (enbid, cellid)` — 后台按 ENBID+CELLID 筛选
- `idx_carrier (carrier)` — 按运营商筛选
- `idx_region (province, city, district)` — 按地区筛选
- `idx_user_id (user_id)` — 按用户查询自己的工参数据
- `UNIQUE INDEX uk_eci (eci)` — **ECI 唯一索引**，by_cell 查询主索引
- `SPATIAL INDEX sp_geom (geom)` — **空间索引**，百万级数据下地理范围查询毫秒级返回

> **导入数据时自动填充 eci**：
> ```sql
> UPDATE fa_base_station_4g SET eci = enbid * 256 + cellid WHERE eci = 0 OR eci IS NULL;
> ```
> 若 Excel 模板中已包含 ECI 列，直接使用；否则后端在导入时自动计算。

> **空间索引使用说明**：查询时用 `ST_Distance_Sphere(geom, POINT(:lng, :lat)) <= :radius`，
> 或更高效的 MBR 预过滤 + 精确距离过滤：
> ```sql
> WHERE MBRContains(
>   ST_GeomFromText(CONCAT('POLYGON((',
>     :lng - :radius/111000, ' ', :lat - :radius/111000, ',',
>     :lng + :radius/111000, ' ', :lat - :radius/111000, ',',
>     :lng + :radius/111000, ' ', :lat + :radius/111000, ',',
>     :lng - :radius/111000, ' ', :lat + :radius/111000, ',',
>     :lng - :radius/111000, ' ', :lat - :radius/111000,
>   '))'), 4326), geom)
>   AND ST_Distance_Sphere(geom, POINT(:lng, :lat)) <= :radius
> ```
> MBR 矩形命中空间索引后再做精确距离计算，性能远优于全表扫描。
>
> 导入数据时同步生成 geom：`geom = ST_SRID(POINT(lng, lat), 4326)`。
> MySQL 5.7 及以上支持 SPATIAL INDEX + SRID 约束。

### 3.3 `fa_base_station_5g`（5G 工参表）

| 字段 | 类型 | 说明 |
|------|------|------|
| id | bigint unsigned PK AI | 主键 |
| user_id | int unsigned DEFAULT 0 | 上传用户 ID（0=系统导入的公共数据） |
| site_code | varchar(64) | 站址编码 |
| site_name | varchar(128) | 站址名 |
| cell_name | varchar(128) | 小区名 |
| carrier | varchar(16) | 运营商（移动/联通/电信，或 00/01/11 标识） |
| province | varchar(32) | 省 |
| city | varchar(32) | 市 |
| district | varchar(32) | 区 |
| gnbid | int unsigned | GNBID（便于后台筛选，= nci / 4096） |
| cellid | int unsigned | CELLID（便于后台筛选，= nci % 4096） |
| nci | bigint unsigned | **NCI = GNBID×4096 + CellID**（36bit 全球小区标识，用于 by_cell 查询） |
| band | varchar(16) | BAND（如 n78/n79） |
| arfcn_ssb | int | SSB ARFCN |
| gscn | int | GSCN |
| arfcn | int | 载波中心 ARFCN |
| pci | int | PCI |
| tac | int | TAC |
| network_mode | varchar(8) | SA/NSA |
| cover_type | varchar(16) | 覆盖类型 |
| lng | decimal(10,6) | 经度 |
| lat | decimal(10,6) | 纬度 |
| geom | point NOT NULL SRID 4326 | 空间坐标点（用于空间索引，lng/lat 同步更新） |
| azimuth | decimal(6,2) | 方位角 |
| mech_tilt | decimal(6,2) | 机械倾角 |
| elec_tilt | decimal(6,2) | 电子倾角 |
| ant_height | decimal(6,2) | 天线挂高 |
| remark | text NULL | 备注 |
| status | enum('normal','hidden') | |
| createtime | int unsigned | 创建时间戳（秒级） |
| updatetime | int unsigned | 更新时间戳（秒级） |

**索引**：
- `idx_gnbid_cellid (gnbid, cellid)` — 后台按 GNBID+CELLID 筛选
- `idx_carrier (carrier)` — 按运营商筛选
- `idx_region (province, city, district)` — 按地区筛选
- `idx_user_id (user_id)` — 按用户查询自己的工参数据
- `UNIQUE INDEX uk_nci (nci)` — **NCI 唯一索引**，by_cell 查询主索引
- `SPATIAL INDEX sp_geom (geom)` — **空间索引**，百万级数据下地理范围查询毫秒级返回

> **导入数据时自动填充 nci**：
> ```sql
> UPDATE fa_base_station_5g SET nci = gnbid * 4096 + cellid WHERE nci = 0 OR nci IS NULL;
> ```
> NCI 为 36bit（最大 68,719,476,735），必须使用 `bigint unsigned` 存储，不能用 int。

### 3.4 `fa_speed_test_record`（测速记录表）

> 字段与 Android `SpeedTestRecord` Entity 严格对齐。

| 字段 | 类型 | 说明 |
|------|------|------|
| id | bigint unsigned PK AI | 主键（云端主键，与本地 id 不冲突） |
| user_id | int unsigned | 上传用户 ID |
| local_id | bigint NULL | 客户端本地 id（用于回执去重） |
| test_time | bigint | 测试时间戳（毫秒时间戳） |
| enb_id_or_gnb_id | int NULL | 占用基站 ENBID 或 GNBID |
| cell_id | int NULL | 占用基站 CELLID |
| rsrp | int NULL | RSRP（dBm，负值） |
| sinr | float NULL | SINR（dB） |
| rsrq | int NULL | RSRQ（dB） |
| rssi | int NULL | RSSI（dBm） |
| ip_address | varchar(64) NULL | IP 地址 |
| latency | float NULL | 延迟（ms） |
| jitter | float NULL | 抖动（ms） |
| dl_rate | float NULL | 下行平均速率（Mbps） |
| ul_rate | float NULL | 上行平均速率（Mbps） |
| dl_rate_max | float NULL DEFAULT 0 | 下行峰值速率（Mbps） |
| ul_rate_max | float NULL DEFAULT 0 | 上行峰值速率（Mbps） |
| network_type | varchar(16) NULL | 网络类型：WiFi / LTE / NR |
| createtime | int unsigned | 上传时间戳（秒级） |

**索引**：
- `idx_user_time (user_id, test_time)` — 按用户+时间查询
- `UNIQUE INDEX idx_user_localid (user_id, local_id)` — 数据库层面保证同一用户同一本地记录不重复上传，业务端捕获唯一冲突异常直接返回已有云端 ID

### 3.5 `fa_gps_record`（卫星打点记录表）

> 字段与 Android `GpsRecord` Entity 严格对齐。

| 字段 | 类型 | 说明 |
|------|------|------|
| id | bigint unsigned PK AI | 主键 |
| user_id | int unsigned | 上传用户 ID |
| local_id | bigint NULL | 客户端本地 id |
| address_name | varchar(255) | 地址名称 |
| record_time | bigint | 记录时间戳（毫秒时间戳） |
| latitude | decimal(10,7) | 纬度（WGS84） |
| longitude | decimal(10,7) | 经度 |
| altitude | decimal(10,2) | 海拔（m） |
| remark | text NULL | 备注 |
| createtime | int unsigned | 上传时间戳（秒级） |

**索引**：
- `idx_user_time (user_id, record_time)` — 按用户+时间查询
- `UNIQUE INDEX idx_user_localid (user_id, local_id)` — 数据库层面保证同一用户同一本地记录不重复上传

### 3.6 `fa_signal_record`（信号采集记录表） — 新增

> Android 端每秒采集一条，用于历史回溯与数据可视化。字段与 `SignalRecord` Entity 对齐。
>
> **重要**：此功能默认**不开启自动上报**，需用户在 App 中手动开启后才会同步数据。
> 后台计划单独增加信号分析/热力图等高级功能模块。

| 字段 | 类型 | 说明 |
|------|------|------|
| id | bigint unsigned PK AI | 主键 |
| user_id | int unsigned | 上传用户 ID |
| local_id | bigint NULL | 客户端本地 id |
| timestamp | bigint | 采集时间戳（毫秒时间戳） |
| tac | int | TAC |
| pci | int | PCI |
| enb_id | int NULL | ENBID（4G） |
| gnb_id | int NULL | GNBID（5G） |
| cell_id | int | CELLID |
| rsrp | int | RSRP |
| sinr | float | SINR |
| rsrq | int | RSRQ |
| rssi | int | RSSI |
| band | varchar(16) NULL | BAND |
| earfcn | int NULL | EARFCN（4G）/ SSB ARFCN（5G） |
| latitude | decimal(10,7) NULL | 纬度 |
| longitude | decimal(10,7) NULL | 经度 |
| slot | tinyint DEFAULT 0 | 来源卡槽（0=卡槽1, 1=卡槽2） |
| createtime | int unsigned | 上传时间戳（秒级） |

**索引**：
- `idx_user_time (user_id, timestamp)` — 按用户+时间查询
- `idx_user_slot (user_id, slot)` — 按卡槽筛选
- `UNIQUE INDEX idx_user_localid (user_id, local_id)` — 数据库层面保证同一用户同一本地记录不重复上传

### 3.7 `fa_operation_log`（操作日志表） — 新增

> 记录用户在前台的关键操作（登录、设备绑定/解绑、基站增删改、记录删除等），用于审计与问题排查。

| 字段 | 类型 | 说明 |
|------|------|------|
| id | bigint unsigned PK AI | 主键 |
| user_id | int unsigned | 操作用户 ID |
| device_id | varchar(64) NULL | 操作设备 ID |
| module | varchar(32) | 模块：`user`/`station_4g`/`station_5g`/`speed_test`/`gps`/`signal`/`auth` |
| action | varchar(32) | 动作：`login`/`logout`/`bind_device`/`unbind_device`/`create`/`update`/`delete`/`import`/`export` |
| target_id | bigint unsigned NULL | 操作目标记录 ID（如基站 ID、记录 ID） |
| description | varchar(255) NULL | 操作描述（如 "删除基站: SZ0001234"） |
| ip | varchar(64) NULL | 客户端 IP |
| user_agent | varchar(255) NULL | 客户端 User-Agent |
| createtime | int unsigned | 操作时间戳（秒级） |

**索引**：
- `idx_user_time (user_id, createtime)` — 按用户查询操作历史
- `idx_module_action (module, action)` — 按模块+动作筛选

---

## 四、REST API 规范

### 4.1 认证（复用 FastAdmin 原生 + 扩展）

> 登录/注册直接复用 FastAdmin 原生 `api/user/login`、`api/user/register` 接口，无需重新开发。
> 仅需在登录响应中**扩展**返回 `isVip`、`vipExpiretime`、`deviceId` 字段，供 App 判断权限。

#### 登录
`POST /api/user/login`

请求体：
```json
{ "username": "admin", "password": "123456", "device_id": "F98C74A0F605A9A5" }
```

> **device_id 必传**：客户端登录前必须先生成 device_id 并随登录请求一起提交。
> **校验流程**：
> 1. 格式校验：必须匹配 `^[A-F0-9]{16}$`，否则返回 `sub_code=1002`
> 2. 若账号未绑定设备（`device_id IS NULL`）：登录成功后自动绑定该 device_id
> 3. 若账号已绑定相同 device_id：直接登录成功
> 4. 若账号已绑定其他 device_id：返回 `sub_code=1010`（设备绑定冲突），需先解绑

响应：
```json
{
  "code": 1,
  "msg": "success",
  "data": {
    "access_token": "eyJhbGciOiJIUzI1NiIsInR5cCI6IkpXVCJ9...",
    "refresh_token": "eyJhbGciOiJIUzI1NiIsInR5cCI6IkpXVCJ9...",
    "expires_in": 7200,
    "userId": 1,
    "username": "admin",
    "nickname": "网优工程师",
    "isVip": 1,
    "vipExpiretime": 1784381704,
    "deviceId": "F98C74A0F605A9A5"
  }
}
```

> **JWT Payload 结构**：
> ```json
> { "user_id": 1, "username": "admin", "is_vip": 1, "device_id": "F98C74A0F605A9A5", "exp": 1784381704 }
> ```
> 不再使用 `role` 字段，所有权限差异基于 `is_vip` 判断。
>
> **device_id 写入 JWT 用途**：后续所有需鉴权的接口请求时，中间件从 JWT 解析 `device_id`，与 fa_user 表中当前账号绑定的 `device_id` 比对，若不一致则拒绝访问（防止 token 被盗用至其他设备）。

#### 注册
`POST /api/user/register`

请求体：
```json
{ "username": "newuser", "password": "123456", "nickname": "新用户" }
```

响应：同登录，`isVip` 默认为 0（普通用户）。

---

### 4.1.1 用户中心

> 用户个人信息管理、设备绑定/解绑、VIP 状态查询。所有接口需登录鉴权。

#### 获取用户信息
`GET /api/user/profile`

响应：
```json
{
  "code": 1, "msg": "success",
  "data": {
    "userId": 1,
    "username": "admin",
    "nickname": "网优工程师",
    "avatar": "/uploads/xxx.png",
    "mobile": "13800138000",
    "email": "admin@example.com",
    "isVip": 1,
    "vipExpiretime": 1784381704,
    "deviceId": "F98C74A0F605A9A5",
    "deviceModel": "Xiaomi/Redmi K40 Pro",
    "deviceBindtime": 1784381704,
    "createtime": 1784381704,
    "logintime": 1784381704,
    "joinip": "127.0.0.1"
  }
}
```

#### 修改个人资料
`POST /api/user/profile_update`

请求体：
```json
{ "nickname": "新昵称", "avatar": "/uploads/xxx.png", "email": "new@example.com" }
```

响应：`{ "code": 1, "msg": "success", "data": null }`

#### 绑定设备
`POST /api/user/bind_device`

请求体：
```json
{ "device_id": "F98C74A0F605A9A5", "device_model": "Xiaomi/Redmi K40 Pro" }
```

响应：
```json
{
  "code": 1, "msg": "设备绑定成功",
  "data": { "deviceId": "F98C74A0F605A9A5", "deviceBindtime": 1784381704 }
}
```

> **校验规则**：
> - `device_id` 格式校验：必须匹配 `^[A-F0-9]{16}$`，否则返回 `sub_code=1002`
> - 若账号已绑定其他设备（`device_id` 不为空且不等于请求的 device_id），返回 `sub_code=1010`（设备绑定冲突）
> - 若账号已绑定相同 device_id，幂等返回成功，不更新 bindtime
> - 绑定成功后写入操作日志（module=user, action=bind_device）

#### 解绑设备
`POST /api/user/unbind_device`

请求体：
```json
{ "device_id": "F98C74A0F605A9A5" }
```

响应：`{ "code": 1, "msg": "设备解绑成功", "data": null }`

> 仅当前已绑定的设备可解绑，解绑后 `device_id`、`device_model`、`device_bindtime` 清空。
> 写入操作日志（module=user, action=unbind_device）。

#### 查询 VIP 状态
`GET /api/user/vip_status`

响应：
```json
{
  "code": 1, "msg": "success",
  "data": {
    "isVip": 1,
    "vipExpiretime": 1784381704,
    "daysRemaining": 30,
    "radiusLimit": 5000,
    "perPageLimit": 500,
    "dailyQueryLimit": 0
  }
}
```

> `daysRemaining`：剩余天数（0=已过期或永久）；`radiusLimit`/`perPageLimit`/`dailyQueryLimit` 根据 VIP 状态返回对应限额。

#### 修改密码
`POST /api/user/change_password`

请求体：
```json
{ "old_password": "123456", "new_password": "654321" }
```

响应：`{ "code": 1, "msg": "密码修改成功", "data": null }`

> 修改成功后使旧 Token 失效，App 需跳转到登录页重新登录。

---

### 4.2 基站工参查询

#### 4.2.1 按地理范围分页查询 4G 基站
`GET /api/base_station_4g/list`

Query 参数：

| 参数        | 类型     | 必填 | 说明                                                                                                 |
|-----------|--------|----|----------------------------------------------------------------------------------------------------|
| lng       | double | 否* | 中心经度（地理查询模式必填）                                                                                     |
| lat       | double | 否* | 中心纬度（地理查询模式必填）                                                                                     |
| radius    | int    | 否* | 半径（米），按 VIP 分级限制：普通用户 `500 ≤ radius ≤ 2000`，VIP 用户 `500 ≤ radius ≤ 5000`，超出自动截断并返回 `sub_code=1008` |
| site_name | string | 否  | 站址名模糊搜索（LIKE `%xxx%`）                                                                              |
| eci       | int    | 否  | 精确匹配 ECI（= ENBID×256 + CellID）                                                                     |
| enbid     | int    | 否  | 精确匹配 ENBID（后台筛选用）                                                                                  |
| cellid    | int    | 否  | 精确匹配 CELLID（后台筛选用）                                                                                 |
| pci       | int    | 否  | 精确匹配 PCI                                                                                           |
| carrier   | string | 否  | 运营商筛选（移动/联通/电信）                                                                                    |
| fields    | string | 否  | 按需返回字段，逗号分隔，如 `id,eci,enbid,cellid,lng,lat,pci`，不传返回全部字段                                           |
| page      | int    | 否  | 页码，默认 1                                                                                            |
| limit     | int    | 否  | 每页数量，默认 100，最大 500                                                                                 |


> *地理查询模式（lng+lat+radius）与关键字查询模式（site_name/enbid/cellid/pci）可组合使用，也可单独使用关键字查询全表分页。

响应：
```json
{
  "code": 1, "msg": "success",
  "data": {
    "total": 156,
    "per_page": 100,
    "current_page": 1,
    "data": [
      {
        "id": 12,
        "siteCode": "SZ0001234",
        "siteName": "深圳福田CBD-1",
        "cellName": "SZ-FutianCBD-1-Sector1",
        "carrier": "移动",
        "eci": 107836889,
        "enbid": 421234,
        "cellid": 45,
        "pci": 120,
        "tac": 20481,
        "earfcn": 1825,
        "band": "B3",
        "bandwidth": "20M",
        "coverType": "宏站",
        "lng": 114.059768,
        "lat": 22.543876,
        "azimuth": 30,
        "mechTilt": 5,
        "elecTilt": 3,
        "antHeight": 30,
        "remark": null
      }
    ]
  }
}
```

> **字段类型规范**：
> - 所有数值字段（enbid/cellid/pci/tac/earfcn/azimuth 等）统一以**原生数字类型**返回（int/float），**不再强制转字符串**
> - 所有字段名统一为 **camelCase**（后端通过全局响应中间件自动转换，详见第十节）
> - `lng/lat` 为 double
>
> **SQL 过滤条件**：使用**空间索引**优化地理查询，先通过 MBR 矩形命中索引，再做精确距离过滤：
> ```sql
> WHERE status = 'normal'
>   [AND MBRContains(
>     ST_GeomFromText(CONCAT('POLYGON((',
>       :lng - :radius/111000, ' ', :lat - :radius/111000, ',',
>       :lng + :radius/111000, ' ', :lat - :radius/111000, ',',
>       :lng + :radius/111000, ' ', :lat + :radius/111000, ',',
>       :lng - :radius/111000, ' ', :lat + :radius/111000, ',',
>       :lng - :radius/111000, ' ', :lat - :radius/111000,
>     '))'), 4326), geom)
>     AND ST_Distance_Sphere(geom, POINT(:lng, :lat)) <= :radius]
>   [AND site_name LIKE :site_name]
>   [AND eci = :eci]
>   [AND enbid = :enbid]
>   [AND cellid = :cellid]
>   [AND pci = :pci]
>   [AND carrier = :carrier]
> ORDER BY id DESC
> LIMIT :limit OFFSET :offset
> ```
> 百万级数据下可从秒级降到毫秒级响应。
>
> **radius 边界校验**（基于 VIP 分级）：
> ```php
> $maxRadius = $isVip ? 5000 : 2000;
> $maxPerPage = $isVip ? 500 : 100;
> $radius = max(500, min($maxRadius, $radius));
> $limit = min($maxPerPage, $limit);
> ```
> 超出范围自动截断，并在响应中返回 `sub_code=1008` 警告（code 仍为 1，表示查询成功但参数被修正）。
>
> **每日查询次数限制**（Redis 计数 `daily_query:{user_id}:{date}`）：
> - 普通用户：1000 次/天，超出返回 `sub_code=1009`
> - VIP 用户：无限制
>
> **fields 按需返回**：当传入 `fields=id,enbid,cellid,lng,lat,pci` 时，后端只 SELECT 指定字段，减少网络带宽。未指定字段在响应中不返回（而非返回 null）。

#### 4.2.2 按地理范围分页查询 5G 基站
`GET /api/base_station_5g/list`

Query 参数同 4.2.1（含 `site_name`/`nci`/`gnbid`/`cellid`/`pci`/`carrier`/`fields` 等筛选条件，5G 中 ECI 换为 NCI、ENBID 换为 GNBID）。

响应：与 4G 类似，字段为 `BaseStation5G` DTO 对齐（siteCode/siteName/cellName/carrier/province/city/district/**nci**/gnbid/cellid/band/arfcnSsb/gscn/arfcn/pci/tac/networkMode/coverType/lng/lat/azimuth/mechTilt/elecTilt/antHeight/remark），字段名统一 camelCase，数值字段原生类型返回。

#### 4.2.3 按小区标识查询 4G 服务小区（基站拉线功能专用）
`GET /api/base_station_4g/by_cell`

Query：`eci=107836889`

> 使用 **ECI 单参数查询**，命中 `uk_eci` 唯一索引。ECI 可由 Android 端 `CellIdentityLte.getCi()` 直接获取，无需客户端拆分计算。

响应：
```json
{
  "code": 1, "msg": "success",
  "data": {
    "siteCode": "...", "siteName": "...", "cellName": "...",
    "carrier": "移动",
    "eci": 107836889, "enbid": 421234, "cellid": 45, "pci": 120,
    "lng": 114.059768, "lat": 22.543876, "azimuth": 30,
    "...": "（同 4.2.1 单条结构，camelCase 字段名）"
  }
}
```

> 若未查到：`{ "code": 0, "sub_code": 1001, "msg": "ECI 基站不存在", "data": null }`
>
> **Redis 缓存策略**（高频查询必须缓存）：
> - 缓存 key：`4g_cell:{eci}`（如 `4g_cell:107836889`）
> - 缓存值：整条基站 JSON
> - 有效期：24 小时（86400 秒）
> - 查询流程：先查 Redis → 命中直接返回；未命中查 DB（走唯一索引 uk_eci）→ 写入 Redis
> - **缓存清理**：后台管理端更新/删除基站工参时，主动 `DEL 4g_cell:{eci}` 保证一致性
> - 缓存穿透保护：DB 查询无结果时写入空标记 `4g_cell:{eci} = NULL`，有效期 5 分钟，避免反复查库

**该接口用于解决"用户当前位置视野外基站"的拉线绘制问题**：当用户在地图上移动时，已加载的基站列表可能不包含当前占用的服务小区。App 调用此接口按 ECI 精确查找，获取经纬度后绘制连线。

#### 4.2.4 按小区标识查询 5G 服务小区
`GET /api/base_station_5g/by_cell`

Query：`nci=2223630363`

> 使用 **NCI 单参数查询**，命中 `uk_nci` 唯一索引。NCI 可由 Android 端 `CellIdentityNr.getNci()` 直接获取，无需客户端拆分计算。

响应：同 4.2.3，字段为 5G 工参。

> Redis 缓存策略同 4.2.3，key 改为 `5g_cell:{nci}`。

> **NCI 大数强转 bigint（重要）**：
>
> NCI 为 36bit（最大 68,719,476,735），超过 PHP `int` 在 32 位系统下的最大值（2,147,483,647）。
> ThinkPHP 5.1 默认通过 `$request->param()` 接收 Query 参数时，若系统为 32 位 PHP，会被强转为 `int` 导致溢出截断；64 位 PHP 虽能承载但**字符串数字**经 URL 传递时也可能因 `intval()` 截断丢失精度。
>
> **后端必须显式以字符串/float 方式接收并校验**：
> ```php
> // ❌ 错误：默认 param() 可能强转 int 导致溢出
> $nci = $this->request->param('nci');
>
> // ✅ 正确：强制按字符串接收，再校验数值范围
> $nciStr = $this->request->param('nci', '', 'trim');
> if (!ctype_digit($nciStr) || strlen($nciStr) > 16) {
>     return json(['code' => 0, 'sub_code' => 1002, 'msg' => 'NCI 参数非法']);
> }
> $nci = (int)$nciStr;  // 64位 PHP 下 int 足够承载
> // 或直接以字符串传入查询条件（MySQL 会自动转换为 BIGINT）
> $where['nci'] = $nciStr;
> ```
>
> **控制器示例**：
> ```php
> public function byCell()
> {
>     $nciStr = $this->request->param('nci', '', 'trim');
>     if (!ctype_digit($nciStr) || strlen($nciStr) > 16 || bccomp($nciStr, '68719476735') > 0) {
>         return json(['code' => 0, 'sub_code' => 1002, 'msg' => 'NCI 参数非法或超出范围']);
>     }
>     $cacheKey = '5g_cell:' . $nciStr;
>     $cached = Cache::store('redis')->get($cacheKey);
>     if ($cached !== null) {
>         return $cached === 'null'
>             ? json(['code' => 0, 'sub_code' => 1001, 'msg' => 'NCI 基站不存在'])
>             : json(['code' => 1, 'msg' => 'success', 'data' => $cached]);
>     }
>     $station = BaseStation5g::where('nci', $nciStr)->find();  // ThinkPHP 字符串传给 BIGINT 列自动转换
>     if (!$station) {
>         Cache::store('redis')->set($cacheKey, 'null', 300);
>         return json(['code' => 0, 'sub_code' => 1001, 'msg' => 'NCI 基站不存在']);
>     }
>     Cache::store('redis')->set($cacheKey, $station->toArray(), 86400);
>     return json(['code' => 1, 'msg' => 'success', 'data' => $station->toArray()]);
> }
> ```
>
> **同理适用于其他 NCI 出现的接口**（`/list?nci=`、`/create`、`/update`、`/delete`），所有接收 nci 参数处必须使用字符串方式接收，避免 `param()` 默认强转。

#### 4.2.5 4G 工参管理（前台 CRUD）

> 工程师可在前台增删改查自己上传的 4G 工参数据，所有操作需登录鉴权并写入操作日志。
>
> **数据归属与权限隔离**：
> - 每条工参记录关联 `user_id`，前台用户只能修改/删除 `user_id = 当前登录ID` 的记录
> - **公共数据保护**：`user_id = 0`（系统导入）的工参记录**禁止前台用户修改/删除**，仅后台管理员可操作
> - 公共数据所有用户均可通过 `list` 接口查询（用于地图展示），但不影响数据归属
> - 用户上传的私有数据（`user_id > 0`）与公共数据通过 `my_list` 接口区分（`my_list` 仅返回 `user_id = 当前登录ID` 的记录）

**新增工参**
`POST /api/base_station_4g/create`

请求体（单条）：
```json
{
  "site_code": "SZ0001234",
  "site_name": "深圳福田CBD-1",
  "cell_name": "SZ-FutianCBD-1-Sector1",
  "carrier": "移动",
  "enbid": 421234,
  "cellid": 45,
  "eci": 107836889,
  "pci": 120,
  "tac": 20481,
  "earfcn": 1825,
  "band": "B3",
  "bandwidth": "20M",
  "cover_type": "宏站",
  "lng": 114.059768,
  "lat": 22.543876,
  "azimuth": 30,
  "mech_tilt": 5,
  "elec_tilt": 3,
  "ant_height": 30,
  "remark": "备注"
}
```

响应：`{ "code": 1, "msg": "创建成功", "data": { "id": 1001, "eci": 107836889 } }`

> 后端自动注入 `user_id`、`createtime`、`updatetime`，并同步生成：
> - `eci = enbid * 256 + cellid`（若请求体未传 eci，自动计算；若已传 eci，则校验 `eci == enbid * 256 + cellid`，不一致返回 `sub_code=1002`）
> - `geom = ST_SRID(POINT(lng, lat), 4326)`
> - 唯一索引冲突时返回 `sub_code=1003`（ECI 已存在）
>
> 写入操作日志（module=station_4g, action=create, target_id=新ID）。

**修改工参**
`POST /api/base_station_4g/update`

请求体：`{ "id": 1001, "site_name": "新站名", ...其他字段 }`

> **数据归属校验**：仅能修改 `user_id = 当前登录ID` 的记录；若记录 `user_id = 0`（公共数据）或属于其他用户，返回 `sub_code=1012`。`user_id` 字段不允许修改。修改后自动更新：
> - `updatetime`
> - `eci`（若 enbid/cellid 变更）
> - `geom`（若 lng/lat 变更）
> - 同时 `DEL 4g_cell:{old_eci}` 和 `4g_cell:{new_eci}` Redis 缓存
>
> 写入操作日志（module=station_4g, action=update, target_id=ID）。

**删除工参**
`POST /api/base_station_4g/delete`

请求体：`{ "id": 1001 }`

> 支持批量：`{ "ids": [1001, 1002, 1003] }`。
> **数据归属校验**：仅能删除 `user_id = 当前登录ID` 的记录；若记录 `user_id = 0`（公共数据）或属于其他用户，返回 `sub_code=1012`（无权操作他人/公共数据）。
> 删除前先查出 eci，删除后 `DEL 4g_cell:{eci}` 清理 Redis 缓存。
> 写入操作日志（module=station_4g, action=delete, target_id=ID）。

**查询我的工参列表**
`GET /api/base_station_4g/my_list?page=1&limit=20&site_name=xxx&carrier=移动`

> 返回当前用户上传的 4G 工参列表，默认 `id DESC` 排序，支持 `site_name`/`carrier`/`eci`/`enbid` 等筛选。

**导出我的工参**
`GET /api/base_station_4g/export?site_name=xxx&carrier=移动`

> 导出当前用户的 4G 工参数据为 Excel，写入操作日志（module=station_4g, action=export）。
>
> **导出数据限制**：同 4.6.4，一次最多导出 10000 条，超出返回 `sub_code=1002`，提示"导出数据超过 10000 条上限，请增加筛选条件后重试"。
> **Excel 模板下载**：`GET /api/base_station_4g/export_template` 返回空白导入模板（在加密白名单中，不加密）。

#### 4.2.5.1 4G 工参 Excel 异步导入

> **设计背景**：工参数据量大（万级～百万级），同步导入会导致 HTTP 请求超时。采用 **think-queue + Redis** 异步队列方案，上传后立即返回 `task_id`，前端通过轮询获取进度和结果。
>
> **适用范围**：前台用户上传自己的工参数据（`user_id` 自动填充当前登录用户）；后台管理员导入公共数据（`user_id = 0`）复用同一套队列，通过参数区分。

**1. 上传 Excel 并创建导入任务**

`POST /api/base_station_4g/import`（`multipart/form-data`，明文传输，见加密白名单）

请求参数（form-data）：

| 字段 | 类型 | 必填 | 说明 |
|------|------|------|------|
| file | file | 是 | Excel 文件（.xlsx/.xls），最大 50MB |
| skip_header | int | 否 | 是否跳过首行（1=跳过，默认 1） |
| is_public | int | 否 | 是否导入为公共数据（1=公共，0=私有，默认 0；仅管理员可传 1） |

响应：
```json
{
  "code": 1,
  "msg": "导入任务已创建",
  "data": {
    "taskId": "import_4g_20260719_123456",
    "fileName": "4g_stations.xlsx",
    "fileSize": 5242880,
    "status": "pending"
  }
}
```

> **校验规则**：
> - 文件格式校验：仅支持 `.xlsx` / `.xls`，使用 [OpenSpout](https://github.com/openspout/openspout) 或 PhpSpreadsheet 解析（OpenSpout 内存占用更低，推荐）
> - 文件大小限制：默认 50MB（可配置），超出返回 `sub_code=1002`
> - 单用户并发限制：同一用户同时只能有 1 个进行中的导入任务（Redis 分布式锁 `import_lock:{user_id}`），超出返回 `sub_code=3001`
> - 上传成功后将文件存入 `runtime/import_station_4g/{user_id}_{taskId}.xlsx`，并推入 think-queue 队列

**2. 查询导入进度**

`GET /api/base_station_4g/import_status?task_id=import_4g_20260719_123456`

响应：
```json
{
  "code": 1,
  "msg": "success",
  "data": {
    "taskId": "import_4g_20260719_123456",
    "status": "running",
    "totalRows": 50000,
    "processedRows": 23450,
    "successCount": 23400,
    "failCount": 50,
    "progress": 46.9,
    "startTime": 1784381704,
    "estimatedEnd": 1784383200
  }
}
```

> **状态枚举**：`pending`（等待中）/ `running`（进行中）/ `completed`（已完成）/ `failed`（失败）
> **进度存储**：Redis key `import_progress:{taskId}`，JSON 结构，由队列任务实时更新
> **进度刷新**：前端每 2~3 秒轮询一次，任务完成后停止轮询

**3. 获取导入结果（含失败明细下载）**

`GET /api/base_station_4g/import_result?task_id=import_4g_20260719_123456`

响应：
```json
{
  "code": 1,
  "msg": "导入完成",
  "data": {
    "taskId": "import_4g_20260719_123456",
    "status": "completed",
    "totalRows": 50000,
    "successCount": 49920,
    "failCount": 80,
    "coveredCount": 35,
    "startTime": 1784381704,
    "endTime": 1784382600,
    "duration": 896,
    "failSummary": [
      { "reason": "必填字段缺失", "count": 45 },
      { "reason": "经纬度格式错误", "count": 25 },
      { "reason": "ECI重复(文件内)", "count": 10 }
    ],
    "failFileUrl": "/uploads/import_fail/import_4g_20260719_123456_fail.xlsx"
  }
}
```

> **失败明细文件**：失败数据连同原始行数据 + "失败原因"列写入 Excel，供用户下载修正后重新上传
> **重复数据覆盖策略**：数据库已存在相同 ECI 的记录时，通过 `REPLACE INTO` 覆盖更新（响应字段 `coveredCount` 为覆盖条数），不视为失败，不计入 `failCount`
> **失败原因枚举**（标准化，便于统计）：
> - `ECI重复(文件内)` / `NCI重复(文件内)`（同一 Excel 文件内重复行，视为数据错误）
> - `ENBID格式错误` / `CELLID格式错误` / `GNBID格式错误`
> - `经纬度格式错误`（不在有效范围内）
> - `必填字段缺失`（site_code/enbid/cellid/lng/lat 等）
> - `运营商不支持`
> - `BAND格式错误`
> - `系统错误`（数据库异常等）

**4. 取消导入任务**

`POST /api/base_station_4g/import_cancel`

请求体：`{ "task_id": "import_4g_20260719_123456" }`

响应：`{ "code": 1, "msg": "已取消", "data": null }`

> 仅能取消自己的任务。取消后 Redis 写入 `import_cancel:{taskId}` 标记，队列任务在下一批次前检查标记，已导入的数据保留不回滚。

---

#### 4.2.6 5G 工参管理（前台 CRUD）

同 4.2.5（含数据归属与公共数据保护规则），接口路径改为 `/api/base_station_5g/create`、`/update`、`/delete`、`/my_list`，字段差异：
- 5G 用 `gnbid`/`cellid`/`nci` 替代 4G 的 `enbid`/`cellid`/`eci`
- 自动生成 `nci = gnbid * 4096 + cellid`（若请求体未传 nci）
- 缓存清理 key 为 `5g_cell:{nci}`
- 唯一索引冲突（uk_nci）返回 `sub_code=1003`

> **公共数据（user_id=0）保护机制统一适用 4G/5G**：前台用户禁止修改/删除系统导入的公共工参，仅可查询。后台管理员可通过 FastAdmin 后台 CRUD 操作公共数据。

**导出我的工参**
`GET /api/base_station_5g/export?site_name=xxx&carrier=移动`

> 导出当前用户的 5G 工参数据为 Excel，写入操作日志（module=station_5g, action=export）。
>
> **导出数据限制**：同 4.6.4，一次最多导出 10000 条，超出返回 `sub_code=1002`。
> **Excel 模板下载**：`GET /api/base_station_5g/export_template` 返回空白导入模板（在加密白名单中，不加密）。

#### 4.2.6.1 5G 工参 Excel 异步导入

> **设计背景**：与 4G 一致，采用 **think-queue + Redis** 异步队列方案。5G 的核心差异在于 **NCI 为 36 位整数（最大 68719476735）**，超出 PHP `PHP_INT_MAX`（64 位系统下虽未溢出，但 32 位系统及 `intval()` 会截断），必须全程按字符串处理。
>
> **与 4G 共用同一套队列架构**（任务类、进度存储、并发锁、取消机制完全一致），仅字段映射、去重字段、计算公式不同。

**1. 上传 Excel 并创建导入任务**

`POST /api/base_station_5g/import`（`multipart/form-data`，明文传输，见加密白名单）

请求参数（form-data）：

| 字段 | 类型 | 必填 | 说明 |
|------|------|------|------|
| file | file | 是 | Excel 文件（.xlsx/.xls），最大 50MB |
| skip_header | int | 否 | 是否跳过首行（1=跳过，默认 1） |
| is_public | int | 否 | 是否导入为公共数据（1=公共，0=私有，默认 0；仅管理员可传 1） |

响应：
```json
{
  "code": 1,
  "msg": "导入任务已创建",
  "data": {
    "taskId": "import_5g_20260719_123456",
    "fileName": "5g_stations.xlsx",
    "fileSize": 5242880,
    "status": "pending"
  }
}
```

> **校验规则**（与 4G 一致）：
> - 文件格式：`.xlsx` / `.xls`，OpenSpout 流式解析
> - 文件大小：默认 50MB，超出返回 `sub_code=1002`
> - 单用户并发：Redis 锁 `import_lock:{user_id}`，4G/5G 共用同一把锁（即用户有 4G 导入进行中时，5G 也无法启动），超出返回 `sub_code=3001`
> - 文件存储：`runtime/import_station_5g/{user_id}_{taskId}.xlsx`，推入 think-queue 队列

**2. 查询导入进度**

`GET /api/base_station_5g/import_status?task_id=import_5g_20260719_123456`

响应：
```json
{
  "code": 1,
  "msg": "success",
  "data": {
    "taskId": "import_5g_20260719_123456",
    "status": "running",
    "totalRows": 80000,
    "processedRows": 38500,
    "successCount": 38420,
    "failCount": 80,
    "progress": 48.1,
    "startTime": 1784381704,
    "estimatedEnd": 1784383200
  }
}
```

> 状态枚举、进度存储、轮询频率与 4G 一致。

**3. 获取导入结果（含失败明细下载）**

`GET /api/base_station_5g/import_result?task_id=import_5g_20260719_123456`

响应：
```json
{
  "code": 1,
  "msg": "导入完成",
  "data": {
    "taskId": "import_5g_20260719_123456",
    "status": "completed",
    "totalRows": 80000,
    "successCount": 79850,
    "failCount": 70,
    "coveredCount": 80,
    "startTime": 1784381704,
    "endTime": 1784382600,
    "duration": 896,
    "failSummary": [
      { "reason": "GNBID格式错误", "count": 40 },
      { "reason": "NCI与GNBID/CELLID不一致", "count": 20 },
      { "reason": "经纬度格式错误", "count": 10 }
    ],
    "failFileUrl": "/uploads/import_fail/import_5g_20260719_123456_fail.xlsx"
  }
}
```

> **失败原因枚举（5G 版本）**：
> - `NCI重复(文件内)`（同一 Excel 文件内重复行，视为数据错误）
> - `GNBID格式错误` / `CELLID格式错误`
> - `NCI与GNBID/CELLID不一致`（NCI ≠ GNBID × 4096 + CELLID）
> - `NCI格式错误`（非 36 位整数范围内）
> - `经纬度格式错误`（不在有效范围内）
> - `必填字段缺失`（site_code/gnbid/cellid/lng/lat 等）
> - `运营商不支持`
> - `系统错误`（数据库异常等）

**4. 取消导入任务**

`POST /api/base_station_5g/import_cancel`

请求体：`{ "task_id": "import_5g_20260719_123456" }`

响应：`{ "code": 1, "msg": "已取消", "data": null }`

> 取消机制与 4G 一致，Redis 写入 `import_cancel:{taskId}` 标记，已导入数据保留不回滚。

**5. 5G 导入模板字段映射**

> 字段顺序与 [6.4 5G 基站导入模板](#64-数据导入格式excel) 完全一致，与 3.3 节 `fa_base_station_5g` 表结构字段对齐。

| Excel 列序 | 表头 | 数据库字段 | 类型 | 必填 | 说明 |
|-----------|------|-----------|------|------|------|
| 1 | 站址编码 | site_code | varchar(64) | 是 | 基站唯一标识 |
| 2 | 站址名 | site_name | varchar(128) | 否 | |
| 3 | 小区名 | cell_name | varchar(128) | 否 | |
| 4 | 运营商 | carrier | varchar(16) | 是 | 移动/联通/电信/广电 |
| 5 | 省 | province | varchar(32) | 否 | |
| 6 | 市 | city | varchar(32) | 否 | |
| 7 | 区 | district | varchar(32) | 否 | |
| 8 | GNBID | gnbid | int unsigned | 是 | 取值 0~16777215 |
| 9 | CELLID | cellid | int unsigned | 是 | 取值 0~4095 |
| 10 | NCI | nci | bigint unsigned | 否 | 36bit 整数，**字符串读取**避免 PHP 截断，未填则由 GNBID×4096+CELLID 计算 |
| 11 | BAND | band | varchar(16) | 否 | 如 n41/n78/n79 |
| 12 | SSB ARFCN | arfcn_ssb | int | 否 | SSB 频点 |
| 13 | GSCN | gscn | int | 否 | |
| 14 | ARFCN | arfcn | int | 否 | 载波频点 |
| 15 | PCI | pci | int | 否 | |
| 16 | TAC | tac | int | 否 | |
| 17 | 组网方式 | network_mode | varchar(8) | 否 | SA/NSA |
| 18 | 覆盖类型 | cover_type | varchar(16) | 否 | 室内/室外 |
| 19 | 经度 | lng | decimal(10,6) | 是 | |
| 20 | 纬度 | lat | decimal(10,6) | 是 | |
| 21 | 方位角 | azimuth | decimal(6,2) | 否 | |
| 22 | 机械倾角 | mech_tilt | decimal(6,2) | 否 | |
| 23 | 电子倾角 | elec_tilt | decimal(6,2) | 否 | |
| 24 | 天线挂高 | ant_height | decimal(6,2) | 否 | |
| 25 | 备注 | remark | text | 否 | |

> **NCI 字符串处理强制要求**（与 3.3 节 `bigint unsigned` 字段类型一致）：
> - 数据库字段 `nci` 类型为 `bigint unsigned`（存储类型，MySQL 最大支持 18446744073709551615，完全覆盖 36bit NCI）
> - Excel 读取 NCI 列时必须用 `(string)$cells[9]` 或 `trim($cells[9])` 接收为字符串，**禁止使用 `intval()`**（32 位 PHP 系统会截断）
> - NCI 计算使用 `bcmath` 扩展：`bcadd(bcmul($gnbid, 4096), $cellid)`，返回字符串
> - 数据库插入时 PDO 会自动将字符串参数转换为 `bigint unsigned`，无需手动转换
> - Redis 缓存 key `5g_cell:{nci}` 中 nci 为字符串（拼接 key 必须为字符串）

**6. 5G 与 4G 差异对照表**

| 维度 | 4G | 5G |
|------|----|----|
| 任务类 | Station4gImport | Station5gImport |
| 任务 ID 前缀 | import_4g_ | import_5g_ |
| 文件存储目录 | runtime/import_station_4g/ | runtime/import_station_5g/ |
| 表名 | fa_base_station_4g | fa_base_station_5g |
| 标识字段 | enbid/cellid/eci | gnbid/cellid/nci |
| 标识计算 | eci = enbid × 256 + cellid | nci = gnbid × 4096 + cellid |
| 标识字段类型 | int unsigned | bigint unsigned（字符串中转避免 PHP 截断） |
| 缓存 key | 4g_cell:{eci} | 5g_cell:{nci} |
| 去重字段 | eci | nci |
| 大数处理 | 无需特殊处理 | NCI 字符串读取 + bcmath 计算，PDO 自动转 bigint |
| 失败原因 | ENBID格式错误/必填字段缺失 | GNBID格式错误/NCI不一致/必填字段缺失 |

---

### 4.3 测速记录同步

> **批量上传通用规范**（适用于 4.3/4.4/4.5 三个 batch_upload 接口）：
> 1. **单次上限**：请求体数组长度 **≤ 500**，超出直接返回 `{ "code": 0, "sub_code": 1007, "msg": "单次上传不超过 500 条" }`
> 2. **分批写入**：后端将数组按 **200 条/批** 拆分，每批一个独立事务 `insertAll`，避免单事务过大导致锁表/内存溢出
> 3. **接口限流**：同一用户 60 秒内最多 **60 次** 请求，超出返回 `{ "code": 0, "sub_code": 1006, "msg": "请求过于频繁，请稍后再试" }`（Redis 计数：`rate_limit:batch_upload:{user_id}`）
> 4. **去重策略**：依赖数据库 `UNIQUE INDEX idx_user_localid (user_id, local_id)`，业务端**先尝试 insert**，捕获唯一冲突异常（MySQL 1062）后查已存在记录的云端 id 返回，减少预查询开销
> 5. **响应结构**：`{ "uploaded": N, "ids": [云端id列表], "duplicates": [被去重的 local_id 列表] }`

#### 4.3.1 批量上传
`POST /api/speed_test_record/batch_upload`

> 鉴权：需登录，`user_id` 从 Token 解析后自动注入，请求体无需 user_id。

请求体（数组，最多 500 条）：
```json
[
  {
    "local_id": 123,
    "test_time": 1784381704000,
    "enb_id_or_gnb_id": 421234,
    "cell_id": 45,
    "rsrp": -85,
    "sinr": 18.5,
    "rsrq": -10,
    "rssi": -65,
    "ip_address": "10.0.0.1",
    "latency": 25.3,
    "jitter": 3.2,
    "dl_rate": 45.6,
    "ul_rate": 12.3,
    "dl_rate_max": 58.2,
    "ul_rate_max": 15.8,
    "network_type": "LTE"
  }
]
```

响应：
```json
{
  "code": 1, "msg": "success",
  "data": { "uploaded": 1, "ids": [101], "duplicates": [] }
}
```

> 后端实现：按 200 条/批分批事务 insert；返回云端主键 id 列表（与请求顺序对应），App 收到后将对应本地记录的 `synced` 标记为 `true`。
> 去重：依赖唯一索引捕获 1062 异常，返回已存在云端 id（放入 `duplicates` 数组）。

#### 4.3.2 拉取云端列表
`GET /api/speed_test_record/list`

Query：`page=1&limit=50&start_time=...&end_time=...`（时间范围可选）

响应：分页结构，`data` 为数组，字段同 4.3.1（多 `id`、`user_id`）。

---

### 4.4 卫星打点记录同步

#### 4.4.1 批量上传
`POST /api/gps_record/batch_upload`

> 适用 4.3 节定义的批量上传通用规范（限 500 条/次、分批 200 事务、60 次/分钟限流、唯一索引去重）。

请求体（数组，最多 500 条）：
```json
[
  {
    "local_id": 45,
    "address_name": "福田 CBD 测试点",
    "record_time": 1784381704000,
    "latitude": 22.5438760,
    "longitude": 114.0597680,
    "altitude": 35.5,
    "remark": "5G 覆盖良好"
  }
]
```

响应：`{ "code":1, "data": { "uploaded": 1, "ids": [201], "duplicates": [] } }`

#### 4.4.2 拉取云端列表
`GET /api/gps_record/list?page=1&limit=50`

响应：分页结构，默认按 `id DESC` 排序。

---

### 4.5 信号采集记录同步（新增）

> 用于 Android 端 `SignalRecord` 同步（每秒一条信号数据）。
> **重要**：此功能默认不开启，需用户在 App 中手动开启后才会同步数据。

#### 4.5.1 批量上传
`POST /api/signal_record/batch_upload`

> 适用 4.3 节定义的批量上传通用规范（限 500 条/次、分批 200 事务、60 次/分钟限流、唯一索引去重）。
> 信号记录每秒一条，App 端应累积至少 100 条再批量上传，避免频繁请求。

请求体（数组，最多 500 条）：
```json
[
  {
    "local_id": 678,
    "timestamp": 1784381704000,
    "tac": 20481,
    "pci": 120,
    "enb_id": 421234,
    "gnb_id": null,
    "cell_id": 45,
    "rsrp": -85,
    "sinr": 18.5,
    "rsrq": -10,
    "rssi": -65,
    "band": "B3",
    "earfcn": 1825,
    "latitude": 22.5438760,
    "longitude": 114.0597680,
    "slot": 0
  }
]
```

响应：`{ "code":1, "data": { "uploaded": 1, "ids": [301], "duplicates": [] } }`

#### 4.5.2 拉取云端列表
`GET /api/signal_record/list?page=1&limit=100&slot=0&start_time=...&end_time=...`

响应：分页结构。

---

### 4.6 测速记录管理（前台）

> 用户在前台管理自己上传的测速记录，所有操作需登录鉴权，自动追加 `user_id = 当前登录用户ID`，只能操作自己的数据。

#### 4.6.1 查询测速记录列表
`GET /api/speed_test_record/my_list`

Query 参数：

| 参数 | 类型 | 说明 |
|------|------|------|
| page | int | 页码，默认 1 |
| limit | int | 每页数量，默认 20，最大 100 |
| start_time | bigint | 起始时间戳（毫秒） |
| end_time | bigint | 结束时间戳（毫秒） |
| network_type | string | 网络类型筛选（WiFi/LTE/NR） |
| order | string | 排序字段，默认 `test_time desc` |

响应：分页结构，字段同 `SpeedTestRecord` DTO。

#### 4.6.2 查询单条测速详情
`GET /api/speed_test_record/detail?id=123`

响应：单条记录详情。

#### 4.6.3 删除测速记录
`POST /api/speed_test_record/delete`

请求体：`{ "ids": [123, 124, 125] }`（支持批量）

响应：`{ "code": 1, "msg": "删除成功", "data": { "deleted": 3 } }`

> 仅能删除自己的记录，写入操作日志（module=speed_test, action=delete）。

#### 4.6.4 导出测速记录
`GET /api/speed_test_record/export?start_time=...&end_time=...`

> 导出当前用户指定时间段的测速记录为 Excel/CSV，写入操作日志（module=speed_test, action=export）。
>
> **导出数据限制**：
> - 一次最多导出 **10000 条**记录
> - 若符合条件的记录超过 10000 条，返回 `sub_code=1002`，提示"导出数据超过 10000 条上限，请缩小时间范围后重试"
> - 建议按天/周分批导出，避免单次数据量过大导致内存溢出

---

### 4.7 地点记录管理（前台）

> 用户在前台管理自己上传的 GPS 打点记录，所有操作需登录鉴权。

#### 4.7.1 查询地点记录列表
`GET /api/gps_record/my_list`

Query 参数：

| 参数 | 类型 | 说明 |
|------|------|------|
| page | int | 页码，默认 1 |
| limit | int | 每页数量，默认 20，最大 100 |
| start_time | bigint | 起始时间戳（毫秒） |
| end_time | bigint | 结束时间戳（毫秒） |
| keyword | string | 地址名称模糊搜索 |

响应：分页结构，字段同 `GpsRecord` DTO。

#### 4.7.2 查询单条地点详情
`GET /api/gps_record/detail?id=45`

响应：单条记录详情。

#### 4.7.3 修改地点记录
`POST /api/gps_record/update`

请求体：`{ "id": 45, "address_name": "新名称", "remark": "新备注" }`

> 仅能修改自己的记录，写入操作日志（module=gps, action=update）。

#### 4.7.4 删除地点记录
`POST /api/gps_record/delete`

请求体：`{ "ids": [45, 46] }`（支持批量）

响应：`{ "code": 1, "msg": "删除成功", "data": { "deleted": 2 } }`

> 仅能删除自己的记录，写入操作日志（module=gps, action=delete）。

#### 4.7.5 导出地点记录
`GET /api/gps_record/export?start_time=...&end_time=...`

> 导出当前用户指定时间段的 GPS 记录为 Excel/CSV，写入操作日志（module=gps, action=export）。
>
> **导出数据限制**：同 4.6.4，一次最多导出 10000 条，超出返回 `sub_code=1002`。

---

### 4.8 信号采集记录管理（前台）

> 用户在前台管理自己上传的信号采集记录，所有操作需登录鉴权。

#### 4.8.1 查询信号记录列表
`GET /api/signal_record/my_list`

Query 参数：

| 参数 | 类型 | 说明 |
|------|------|------|
| page | int | 页码，默认 1 |
| limit | int | 每页数量，默认 50，最大 200 |
| slot | int | 卡槽筛选（0/1） |
| start_time | bigint | 起始时间戳（毫秒） |
| end_time | bigint | 结束时间戳（毫秒） |

响应：分页结构。

#### 4.8.2 删除信号记录
`POST /api/signal_record/delete`

请求体：`{ "ids": [301, 302] }`（支持批量）

响应：`{ "code": 1, "msg": "删除成功", "data": { "deleted": 2 } }`

> 仅能删除自己的记录，写入操作日志（module=signal, action=delete）。

#### 4.8.3 清空信号记录
`POST /api/signal_record/clear`

请求体：`{ "before_time": 1784381704000 }`（清空指定时间之前的所有记录，不传则清空全部）

响应：`{ "code": 1, "msg": "清空成功", "data": { "deleted": 1234 } }`

> 仅能清空自己的记录，写入操作日志（module=signal, action=delete, description=清空N条）。

#### 4.8.4 导出信号记录
`GET /api/signal_record/export?start_time=...&end_time=...`

> 导出当前用户指定时间段的信号采集记录为 Excel/CSV，写入操作日志（module=signal, action=export）。
>
> **导出数据限制**：同 4.6.4，一次最多导出 10000 条，超出返回 `sub_code=1002`。

---

### 4.9 操作日志管理（前台）

> 用户在前台查看自己的操作历史，所有操作需登录鉴权，只能查看自己的日志。

#### 4.9.1 查询操作日志列表
`GET /api/operation_log/my_list`

Query 参数：

| 参数 | 类型 | 说明 |
|------|------|------|
| page | int | 页码，默认 1 |
| limit | int | 每页数量，默认 20，最大 100 |
| module | string | 模块筛选（user/station_4g/station_5g/speed_test/gps/signal/auth） |
| action | string | 动作筛选（login/logout/bind_device/unbind_device/create/update/delete/import/export） |
| start_time | int | 起始时间戳（秒级） |
| end_time | int | 结束时间戳（秒级） |

响应：
```json
{
  "code": 1, "msg": "success",
  "data": {
    "total": 56,
    "per_page": 20,
    "current_page": 1,
    "data": [
      {
        "id": 101,
        "userId": 1,
        "deviceId": "F98C74A0F605A9A5",
        "module": "station_4g",
        "action": "create",
        "targetId": 1001,
        "description": "新增4G基站: SZ0001234",
        "ip": "127.0.0.1",
        "userAgent": "NetoptPocket/1.0",
        "createtime": 1784381704
      }
    ]
  }
}
```

> 默认按 `id DESC` 排序，自动追加 `user_id = 当前登录用户ID`。

#### 4.9.2 查询单条日志详情
`GET /api/operation_log/detail?id=101`

响应：单条日志详情。

---

## 五、基站拉线功能 — 完整实现计划

### 5.1 现状分析
Android 端 `MapFragment` 已有 `drawServingCellLine()` 方法骨架，但存在以下问题导致功能未实际生效：
1. `baiduMap.setOnMapStatusChangeListener` 监听器被**注释掉**，地图平移/缩放不会触发数据加载
2. `viewModel.load4gStations()` / `load5gStations()` 在 Fragment 中**从未被调用**
3. 服务小区匹配仅依赖已加载列表的本地 `find()`，当用户当前位置视野外无对应基站时无法绘制连线
4. `viewModel.refreshCurrentCell()` 只读取卡槽0，未支持双卡切换

### 5.2 后端配套接口（已包含在第四节）
- `GET /api/base_station_4g/by_cell?eci=` — 按 ECI 查询 4G 服务小区（解决视野外问题）
- `GET /api/base_station_5g/by_cell?nci=` — 按 NCI 查询 5G 服务小区

> Android 端直接传入 `CellIdentityLte.getCi()` / `CellIdentityNr.getNci()` 的返回值，无需拆分计算。
> 后端走 `uk_eci` / `uk_nci` 唯一索引，命中 Redis 缓存时毫秒级返回。

### 5.3 Android 端实现计划（供 Agent 参考，本 spec 不实现）

#### 5.3.1 MapFragment 激活地图监听
```kotlin
baiduMap.setOnMapStatusChangeListener(object : BaiduMap.OnMapStatusChangeListener {
    override fun onMapStatusChangeFinish(status: MapStatus) {
        val center = status.target
        val radius = DistanceUtil.getDistance(center, status.bound.northeast).toInt()
            .coerceIn(500, 10000)
        if (viewModel.shouldReload(center.longitude, center.latitude, status.zoom)) {
            viewModel.updateMapState(center.longitude, center.latitude, status.zoom)
            viewModel.load4gStations(center.longitude, center.latitude, radius, 1)
            viewModel.load5gStations(center.longitude, center.latitude, radius, 1)
        }
    }
    // 其他空实现
})
```

#### 5.3.2 首次加载基于定位
```kotlin
locationService.location.observe(viewLifecycleOwner) { loc ->
    currentLocation = loc
    if (viewModel.stations4G.value.isNullOrEmpty() &&
        viewModel.stations5G.value.isNullOrEmpty()) {
        val centerLng = loc.longitude
        val centerLat = loc.latitude
        viewModel.load4gStations(centerLng, centerLat, 2000, 1)
        viewModel.load5gStations(centerLng, centerLat, 2000, 1)
    }
    drawServingCellLine()
}
```

#### 5.3.3 服务小区拉线绘制逻辑优化
当 `drawServingCellLine()` 在已加载列表中找不到匹配基站时，调用 `by_cell` API 异步查询：
```kotlin
private fun drawServingCellLine() {
    val cell = viewModel.currentCell.value ?: return
    val loc = currentLocation ?: return
    val myLatLng = LatLng(loc.latitude, loc.longitude)

    when (cell.networkType) {
        "LTE" -> {
            // 优先匹配视野内已加载基站（使用 ECI 单参数匹配）
            val local = viewModel.stations4G.value?.find {
                it.eci == cell.ci?.toString()
            }
            if (local != null) {
                drawLine(myLatLng, LatLng(local.lat, local.lng))
            } else {
                // 视野外查询，使用 ECI 单参数（见 7.4/7.12 节）
                viewModel.fetchServingCell4g(cell.ci!!) { station ->
                    station?.let { drawLine(myLatLng, LatLng(it.lat, it.lng)) }
                }
            }
        }
        "NR" -> {
            // 5G 使用 NCI 单参数（cell.ci 即 CellIdentityNr.getNci() 返回的 Long）
            viewModel.fetchServingCell5g(cell.ci!!) { station ->
                station?.let { drawLine(myLatLng, LatLng(it.lat, it.lng)) }
            }
        }
    }
}
```

#### 5.3.4 双卡支持
`refreshCurrentCell(slot: Int)` 参数化，监听 `HomeViewModel.currentSlot` 切换事件。

---

## 六、FastAdmin 后端实现清单

### 6.1 后台菜单（admin 端，自动 CRUD）

| 菜单名 | 控制器 | 说明 |
|---------|--------|------|
| 4G 基站库 | `basestation4g` | 支持 Excel 批量导入工参 |
| 5G 基站库 | `basestation5g` | 支持 Excel 批量导入工参 |
| 测速记录 | `speedtestrecord` | 只读查看（用户上传数据） |
| GPS 打点 | `gpsrecord` | 只读查看 |
| 信号采集 | `signalrecord` | 只读查看 |
| 操作日志 | `operationlog` | 只读查看所有用户的操作日志 |
| 用户管理 | `user`（FastAdmin 内置） | 扩展字段：VIP 状态、设备绑定信息 |

> FastAdmin 一键 CRUD 命令：`php think crud -t base_station_4g -c basestation4g` 等。
> Excel 导入使用 FastAdmin 内置 `phpoffice/phpspreadsheet`，需在对应控制器实现 `import()` 方法。

### 6.2 API 端控制器（api 模块）

新建以下控制器，位于 `application/api/controller/`：

| 文件 | 接口 |
|------|------|
| `User.php` | 扩展 `login/register`（含 isVip/deviceId）、`profile()`、`profileUpdate()`、`bindDevice()`、`unbindDevice()`、`vipStatus()`、`changePassword()`、`refreshToken()`、`logout()` |
| `Common.php` | `publicKey()`（获取 RSA 公钥，加密前置接口） |
| `BaseStation4g.php` | `list()`、`byCell()`、`create()`、`update()`、`delete()`、`myList()`、`import()`、`importStatus()`、`importResult()`、`importCancel()`、`exportTemplate()` |
| `BaseStation5g.php` | `list()`、`byCell()`、`create()`、`update()`、`delete()`、`myList()`、`import()`、`importStatus()`、`importResult()`、`importCancel()`、`exportTemplate()` |
| `SpeedTestRecord.php` | `batchUpload()`、`list()`、`myList()`、`detail()`、`delete()`、`export()` |
| `GpsRecord.php` | `batchUpload()`、`list()`、`myList()`、`detail()`、`update()`、`delete()`、`export()` |
| `SignalRecord.php` | `batchUpload()`、`list()`、`myList()`、`delete()`、`clear()`、`export()` |
| `OperationLog.php` | `myList()`、`detail()` |

> 另需在 `application/common/model/` 创建对应 Model：`BaseStation4g.php`、`BaseStation5g.php`、`SpeedTestRecord.php`、`GpsRecord.php`、`SignalRecord.php`、`OperationLog.php`，以及公共 Trait `OperationLogTrait.php` 用于在增删改操作中自动写入日志。

### 6.3 鉴权配置（基于 VIP + 数据归属隔离）

> **不再使用 admin/user 角色区分**，所有用户均为普通工程师，权限差异通过 VIP 状态控制。
> 数据隔离通过 `user_id` 自动注入实现，每个用户只能操作自己的数据。

JWT Payload 中携带 `is_vip` 字段，中间件统一处理：

| 接口分类 | 普通用户 (is_vip=0) | VIP 用户 (is_vip=1) |
|----------|---------------------|---------------------|
| 4G/5G 基站 `list`（查询公共+私有数据） | ✅ radius ≤ 2000m，每页 ≤ 100，1000 次/天 | ✅ radius ≤ 5000m，每页 ≤ 500，无限次 |
| 4G/5G `by_cell` | ✅ | ✅ |
| 4G/5G `create`/`update`/`delete` | ✅ 仅自己数据 (`user_id = 当前登录ID`)；公共数据 (`user_id=0`) 禁止操作，返回 `sub_code=1012` | ✅ 同左 |
| 4G/5G `my_list` | ✅ 仅自己数据 (`user_id = 当前登录ID`) | ✅ 同左 |
| 记录 `batch_upload` | ✅ 仅自己数据 | ✅ 仅自己数据 |
| 记录 `my_list`/`delete`/`export` | ✅ 仅自己数据 | ✅ 仅自己数据 |
| `operation_log/my_list` | ✅ 仅自己日志 | ✅ 仅自己日志 |
| `user/profile`/`bind_device`/`unbind_device` | ✅ | ✅ |

**中间件实现要点**：
```php
// VIP 状态从 JWT 解析
$isVip = $this->auth->is_vip == 1;

// 基站查询 radius/limit/查询次数 校验
$maxRadius = $isVip ? 5000 : 2000;
$maxPerPage = $isVip ? 500 : 100;
$dailyLimit = $isVip ? 0 : 1000;  // 0 表示无限

// 用户数据隔离：所有"我的XX"接口自动追加 user_id 条件
$where['user_id'] = $this->auth->id;

// 删除/修改操作校验数据归属
$record = Model::where('id', $id)->find();
if (!$record) {
    return json(['code' => 0, 'sub_code' => 1001, 'msg' => '记录不存在']);
}
// 公共数据（user_id=0）或他人数据禁止操作
if ($record['user_id'] == 0 || $record['user_id'] != $this->auth->id) {
    return json(['code' => 0, 'sub_code' => 1012, 'msg' => '无权操作他人/公共数据']);
}
```

### 6.4 数据导入格式（Excel）

#### 4G 基站导入模板
表头列：站址编号 | 站址名 | 小区名 | 运营商 | 省 | 市 | 区 | ENBID | CELLID | ECI(可选) | PCI | TAC | EARFCN | BAND | 带宽 | 覆盖类型 | 经度 | 纬度 | 方位角 | 机械倾角 | 电子倾角 | 天线挂高 | 备注

> 导入时需自动生成 `geom = ST_SRID(POINT(lng, lat), 4326)` 字段。
> ECI 列可选：若为空由后端自动计算 `ENBID×256+CELLID`，若已传则校验一致性。
> 字段顺序与 5G 模板保持一致（省/市/区位于运营商之后）。

#### 5G 基站导入模板
表头列：站址编码 | 站址名 | 小区名 | 运营商 | 省 | 市 | 区 | GNBID | CELLID | NCI(可选) | BAND | SSB ARFCN | GSCN | ARFCN | PCI | TAC | 组网方式 | 覆盖类型 | 经度 | 纬度 | 方位角 | 机械倾角 | 电子倾角 | 天线挂高 | 备注

> 导入时需自动生成 `geom = ST_SRID(POINT(lng, lat), 4326)` 字段。
> NCI 列可选：若为空由后端自动计算 `GNBID×4096+CELLID`，若已传则校验一致性；注意 NCI 为大整数，需按字符串读取。

---

### 6.5 异步导入队列实现（think-queue + Redis）

#### 6.5.1 技术选型

| 组件 | 选型 | 说明 |
|------|------|------|
| 队列驱动 | Redis（`topthink/think-queue`） | FastAdmin 官方推荐，与现有 Redis 缓存复用 |
| Excel 解析 | OpenSpout | 流式读取，内存占用低（MB 级 vs PhpSpreadsheet 百 MB 级），适合百万行数据 |
| 失败明细导出 | OpenSpout Writer | 流式写入失败明细 Excel |
| 进度存储 | Redis `import_progress:{taskId}` | JSON 结构，实时更新 |
| 并发控制 | Redis 分布式锁 `import_lock:{user_id}` | 单用户同时仅 1 个导入任务 |

#### 6.5.2 队列任务类

新增 `application/api/queue/Station4gImport.php`（5G 类似，略）：

```php
<?php
namespace app\api\queue;

use think\Cache;
use think\Db;
use think\queue\Job;
use OpenSpout\Reader\Common\Creator\ReaderEntityFactory;

class Station4gImport
{
    const BATCH_SIZE = 500;      // 每批插入行数
    const PROGRESS_KEY = 'import_progress:';
    const CANCEL_KEY = 'import_cancel:';

    public function fire(Job $job, $data)
    {
        $taskId = $data['task_id'];
        $userId = $data['user_id'];
        $filePath = $data['file_path'];
        $skipHeader = $data['skip_header'] ?? 1;
        $isPublic = $data['is_public'] ?? 0;

        // 初始化进度
        $progress = [
            'taskId' => $taskId,
            'status' => 'running',
            'totalRows' => 0,
            'processedRows' => 0,
            'successCount' => 0,
            'coveredCount' => 0,
            'failCount' => 0,
            'failSummary' => [],
            'failRows' => [],
            'startTime' => time(),
            'endTime' => 0,
            'progress' => 0,
        ];
        Cache::store('redis')->set(self::PROGRESS_KEY . $taskId, json_encode($progress));

        try {
            // 1. 流式读取 Excel
            $reader = ReaderEntityFactory::createXLSXReader();
            $reader->open($filePath);

            // 先统计总行数（快速扫描，OpenSpout 不支持直接获取总行数，可通过 countSheet 估算或流式计数）
            $totalRows = $this->countRows($reader, $skipHeader);
            $progress['totalRows'] = $totalRows;
            Cache::store('redis')->set(self::PROGRESS_KEY . $taskId, json_encode($progress));

            // 重新打开文件开始正式导入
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
                    if ($skipHeader && $rowIndex === 1) continue;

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
                            Cache::store('redis')->set(self::PROGRESS_KEY . $taskId, json_encode($progress));
                            $job->delete();
                            $this->writeFailFile($taskId, $failRows);
                            $reader->close();
                            return;
                        }

                        // 更新进度
                        $progress['processedRows'] = $processed;
                        $progress['successCount'] = $success;
                        $progress['coveredCount'] = $covered;
                        $progress['failCount'] = $fail;
                        $progress['failSummary'] = $failSummary;
                        $progress['progress'] = $totalRows > 0 ? round($processed / $totalRows * 100, 1) : 0;
                        Cache::store('redis')->set(self::PROGRESS_KEY . $taskId, json_encode($progress));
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
            Cache::store('redis')->set(self::PROGRESS_KEY . $taskId, json_encode($progress), 86400 * 7); // 保留7天

            // 6. 生成失败明细文件
            if (!empty($failRows)) {
                $failFileUrl = $this->writeFailFile($taskId, $failRows);
                $progress['failFileUrl'] = $failFileUrl;
                Cache::store('redis')->set(self::PROGRESS_KEY . $taskId, json_encode($progress), 86400 * 7);
            }

            // 7. 写入操作日志
            Db::name('operation_log')->insert([
                'user_id' => $userId,
                'module' => 'station_4g',
                'action' => 'import',
                'description' => "4G工参导入: 成功{$success}条, 失败{$fail}条",
                'ip' => request()->ip(),
                'createtime' => time(),
            ]);

            // 释放用户锁
            Cache::store('redis')->rm('import_lock:' . $userId);

            $job->delete();
        } catch (\Exception $e) {
            // 异常处理
            $progress['status'] = 'failed';
            $progress['endTime'] = time();
            $progress['errorMessage'] = $e->getMessage();
            Cache::store('redis')->set(self::PROGRESS_KEY . $taskId, json_encode($progress), 86400 * 7);
            Cache::store('redis')->rm('import_lock:' . $userId);
            $job->delete();
        }
    }

    /**
     * 批量插入 + 失败逐条降级
     * 策略：文件内重复标记失败；数据库已存在直接覆盖（REPLACE INTO），不视为失败
     */
    private function insertBatch($batch, &$failRows, &$failSummary, &$fail)
    {
        $success = 0;
        $currentFail = 0;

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
                return ['success' => 0, 'fail' => $fail + $currentFail, 'failRows' => $failRows, 'failSummary' => $failSummary];
            }

            // 阶段B：查询数据库已存在的 ECI（用于统计 coveredCount 覆盖条数）
            $eciList = array_column($dedupBatch, 'eci');
            $existingCount = Db::name('base_station_4g')
                ->where('eci', 'in', $eciList)
                ->count();
            $covered = $existingCount;  // 命中唯一索引的记录数即为覆盖条数

            // 阶段C：批量插入（REPLACE 模式）+ 兜底降级
            // 使用 REPLACE INTO 或 ON DUPLICATE KEY UPDATE 由唯一索引 uk_eci 触发覆盖更新
            Db::startTrans();
            try {
                // ThinkPHP 5.1 insertAll 第二参数 $replace=true 启用 REPLACE INTO
                // 命中唯一索引 uk_eci 时：先 DELETE 旧记录，再 INSERT 新记录
                Db::name('base_station_4g')->insertAll($dedupBatch, true);
                Db::commit();
                $success = count($dedupBatch);
            } catch (\Exception $e) {
                Db::rollback();
                // 批量失败降级为逐条插入（仍使用 REPLACE 模式）
                $covered = 0;  // 重置覆盖计数，逐条插入时重新统计
                foreach ($dedupBatch as $item) {
                    try {
                        $existed = Db::name('base_station_4g')->where('eci', $item['eci'])->find();
                        Db::name('base_station_4g')->insert($item, true);
                        $success++;
                        if ($existed) $covered++;
                    } catch (\Exception $e2) {
                        // 仅系统错误才标记失败（唯一冲突已被 REPLACE 处理，不会到此分支）
                        $failRows[] = array_merge($item, ['fail_reason' => '系统错误']);
                        $failSummary['系统错误'] = ($failSummary['系统错误'] ?? 0) + 1;
                        $currentFail++;
                    }
                }
            }

            // 批量更新 Redis 缓存（逐条更新，由 list 接口的查询缓存兜底，这里仅预热 by_cell 缓存）
            foreach ($dedupBatch as $item) {
                $cacheKey = '4g_cell:' . $item['eci'];
                Cache::store('redis')->set($cacheKey, json_encode($item), 86400);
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
            'success' => $success,
            'covered' => $covered,
            'fail' => $fail + $currentFail,
            'failRows' => $failRows,
            'failSummary' => $failSummary,
        ];
    }

    private function validateRow($row)
    {
        // 必填字段校验
        if (empty($row['site_code'])) return '必填字段缺失(站址编号)';
        if (empty($row['enbid']) || !is_numeric($row['enbid'])) return 'ENBID格式错误';
        if (empty($row['cellid']) || !is_numeric($row['cellid'])) return 'CELLID格式错误';
        if (empty($row['lng']) || !is_numeric($row['lng']) || $row['lng'] < -180 || $row['lng'] > 180) return '经纬度格式错误';
        if (empty($row['lat']) || !is_numeric($row['lat']) || $row['lat'] < -90 || $row['lat'] > 90) return '经纬度格式错误';

        // ECI 校验（若已有）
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
     */
    private function mapRowToStation($cells, $userId, $isPublic)
    {
        $uid = $isPublic ? 0 : $userId;
        $enbid = intval($cells[7] ?? 0);   // 第8列 ENBID
        $cellid = intval($cells[8] ?? 0);  // 第9列 CELLID
        $eci = isset($cells[9]) && trim($cells[9]) !== '' ? intval($cells[9]) : $enbid * 256 + $cellid;
        $lng = floatval($cells[16] ?? 0);  // 第17列 经度
        $lat = floatval($cells[17] ?? 0);  // 第18列 纬度

        return [
            'user_id' => $uid,
            'site_code' => trim($cells[0] ?? ''),       // 第1列
            'site_name' => trim($cells[1] ?? ''),        // 第2列
            'cell_name' => trim($cells[2] ?? ''),       // 第3列
            'carrier' => trim($cells[3] ?? ''),         // 第4列
            'province' => trim($cells[4] ?? ''),        // 第5列
            'city' => trim($cells[5] ?? ''),            // 第6列
            'district' => trim($cells[6] ?? ''),        // 第7列
            'enbid' => $enbid,                          // 第8列
            'cellid' => $cellid,                        // 第9列
            'eci' => $eci,                              // 第10列
            'pci' => intval($cells[10] ?? 0),           // 第11列
            'tac' => intval($cells[11] ?? 0),           // 第12列
            'earfcn' => intval($cells[12] ?? 0),         // 第13列
            'band' => trim($cells[13] ?? ''),           // 第14列
            'bandwidth' => trim($cells[14] ?? ''),      // 第15列
            'cover_type' => trim($cells[15] ?? ''),     // 第16列
            'lng' => $lng,                              // 第17列
            'lat' => $lat,                              // 第18列
            'geom' => Db::raw("ST_SRID(POINT({$lng}, {$lat}), 4326)"),
            'azimuth' => isset($cells[18]) ? floatval($cells[18]) : null,    // 第19列
            'mech_tilt' => isset($cells[19]) ? floatval($cells[19]) : null,  // 第20列
            'elec_tilt' => isset($cells[20]) ? floatval($cells[20]) : null,  // 第21列
            'ant_height' => isset($cells[21]) ? floatval($cells[21]) : null,// 第22列
            'remark' => isset($cells[22]) ? trim($cells[22]) : null,         // 第23列
            'status' => 'normal',
            'createtime' => time(),
            'updatetime' => time(),
        ];
    }

    private function writeFailFile($taskId, $failRows)
    {
        // 用 OpenSpout Writer 将失败行写入 Excel，返回 URL
        $fileName = $taskId . '_fail.xlsx';
        $filePath = ROOT_PATH . 'public' . DS . 'uploads' . DS . 'import_fail' . DS . $fileName;
        // ... (OpenSpout 写入逻辑，包含原始列 + "失败原因" 列)
        return '/uploads/import_fail/' . $fileName;
    }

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
```

> **关键设计点**：
> 1. **流式读取**：OpenSpout 逐行读取，百万行数据内存占用 < 50MB，避免 OOM
> 2. **批量插入 + 逐条降级**：500 行/批，批量成功性能最优；批量失败时降级逐条插入，仅系统错误才标记失败
> 3. **文件内去重 + 数据库覆盖**：阶段 A 文件内 hash 去重（同文件重复视为数据错误）；数据库已存在相同 ECI 时通过 `REPLACE INTO` 覆盖更新，不视为失败（用户重新导入即视为修正数据）
> 4. **实时进度**：每批更新 Redis 进度，前端轮询获取
> 5. **取消机制**：检查 Redis 取消标记，支持随时终止，已导入数据不回滚
> 6. **失败明细**：失败行保留原始数据 + 失败原因，导出 Excel 供修正
> 7. **缓存预热**：成功导入的基站同步写入 Redis by_cell 缓存，提升首次查询速度
> 8. **5G 版本注意**：NCI 列必须按字符串读取，所有涉及 nci 的比较和插入使用字符串，避免 PHP int 截断

#### 6.5.3 队列任务类（5G 版本）

新增 `application/api/queue/Station5gImport.php`。整体结构与 `Station4gImport` 一致，**核心差异**：
1. `nci` 列按字符串读取，全程不使用 `intval()`（数据库字段为 `bigint unsigned`，PDO 自动转换）
2. NCI 计算使用 `bcmath` 扩展（`bcmul`），避免 PHP int 在 32 位系统溢出
3. 去重字段改为 `nci`，缓存 key 为 `5g_cell:{nci}`
4. 字段映射对应 5G 模板（含 province/city/district，无 bandwidth，与 3.3 节表结构一致）
5. **重复数据覆盖策略**：数据库已存在相同 nci 的记录时，使用 `REPLACE INTO` 覆盖更新，不视为失败

```php
<?php
namespace app\api\queue;

use think\Cache;
use think\Db;
use think\queue\Job;
use OpenSpout\Reader\Common\Creator\ReaderEntityFactory;

class Station5gImport
{
    const BATCH_SIZE = 500;
    const PROGRESS_KEY = 'import_progress:';
    const CANCEL_KEY = 'import_cancel:';
    const TABLE_NAME = 'base_station_5g';
    const CACHE_PREFIX = '5g_cell:';

    public function fire(Job $job, $data)
    {
        $taskId = $data['task_id'];
        $userId = $data['user_id'];
        $filePath = $data['file_path'];
        $skipHeader = $data['skip_header'] ?? 1;
        $isPublic = $data['is_public'] ?? 0;

        // 初始化进度（结构同 4G）
        $progress = [
            'taskId' => $taskId,
            'status' => 'running',
            'totalRows' => 0,
            'processedRows' => 0,
            'successCount' => 0,
            'coveredCount' => 0,
            'failCount' => 0,
            'failSummary' => [],
            'failRows' => [],
            'startTime' => time(),
            'endTime' => 0,
            'progress' => 0,
        ];
        Cache::store('redis')->set(self::PROGRESS_KEY . $taskId, json_encode($progress));

        try {
            // 1. 流式读取 Excel
            $reader = ReaderEntityFactory::createXLSXReader();
            $reader->open($filePath);
            $totalRows = $this->countRows($reader, $skipHeader);
            $progress['totalRows'] = $totalRows;
            Cache::store('redis')->set(self::PROGRESS_KEY . $taskId, json_encode($progress));

            // 重新打开开始正式导入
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
                    if ($skipHeader && $rowIndex === 1) continue;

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

                    // 3. 批量插入
                    if (count($batch) >= self::BATCH_SIZE) {
                        $result = $this->insertBatch($batch, $failRows, $failSummary, $fail);
                        $success += $result['success'];
                        $fail = $result['fail'];
                        $failRows = $result['failRows'];
                        $failSummary = $result['failSummary'];
                        $batch = [];

                        if (Cache::store('redis')->has(self::CANCEL_KEY . $taskId)) {
                            $progress['status'] = 'cancelled';
                            $progress['endTime'] = time();
                            $progress['processedRows'] = $processed;
                            $progress['successCount'] = $success;
                            $progress['failCount'] = $fail;
                            $progress['failSummary'] = $failSummary;
                            $progress['progress'] = $totalRows > 0 ? round($processed / $totalRows * 100, 1) : 0;
                            Cache::store('redis')->set(self::PROGRESS_KEY . $taskId, json_encode($progress));
                            $job->delete();
                            $this->writeFailFile($taskId, $failRows);
                            $reader->close();
                            return;
                        }

                        $progress['processedRows'] = $processed;
                        $progress['successCount'] = $success;
                        $progress['failCount'] = $fail;
                        $progress['failSummary'] = $failSummary;
                        $progress['progress'] = $totalRows > 0 ? round($processed / $totalRows * 100, 1) : 0;
                        Cache::store('redis')->set(self::PROGRESS_KEY . $taskId, json_encode($progress));
                    }
                }
            }

            // 4. 最后一批
            if (!empty($batch)) {
                $result = $this->insertBatch($batch, $failRows, $failSummary, $fail);
                $success += $result['success'];
                $fail = $result['fail'];
                $failRows = $result['failRows'];
                $failSummary = $result['failSummary'];
            }

            $reader->close();

            // 5. 完成
            $progress['status'] = 'completed';
            $progress['processedRows'] = $processed;
            $progress['successCount'] = $success;
            $progress['failCount'] = $fail;
            $progress['failSummary'] = $failSummary;
            $progress['endTime'] = time();
            $progress['duration'] = $progress['endTime'] - $progress['startTime'];
            $progress['progress'] = 100;
            Cache::store('redis')->set(self::PROGRESS_KEY . $taskId, json_encode($progress), 86400 * 7);

            // 6. 生成失败明细文件
            if (!empty($failRows)) {
                $failFileUrl = $this->writeFailFile($taskId, $failRows);
                $progress['failFileUrl'] = $failFileUrl;
                Cache::store('redis')->set(self::PROGRESS_KEY . $taskId, json_encode($progress), 86400 * 7);
            }

            // 7. 操作日志
            Db::name('operation_log')->insert([
                'user_id' => $userId,
                'module' => 'station_5g',
                'action' => 'import',
                'description' => "5G工参导入: 成功{$success}条, 失败{$fail}条",
                'ip' => request()->ip(),
                'createtime' => time(),
            ]);

            Cache::store('redis')->rm('import_lock:' . $userId);
            $job->delete();
        } catch (\Exception $e) {
            $progress['status'] = 'failed';
            $progress['endTime'] = time();
            $progress['errorMessage'] = $e->getMessage();
            Cache::store('redis')->set(self::PROGRESS_KEY . $taskId, json_encode($progress), 86400 * 7);
            Cache::store('redis')->rm('import_lock:' . $userId);
            $job->delete();
        }
    }

    /**
     * 批量插入 + 失败逐条降级（5G 版本，去重字段为 nci）
     * 策略：文件内重复标记失败；数据库已存在直接覆盖（REPLACE INTO），不视为失败
     */
    private function insertBatch($batch, &$failRows, &$failSummary, &$fail)
    {
        $success = 0;
        $currentFail = 0;
        $covered = 0; // 覆盖更新计数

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
                return ['success' => 0, 'covered' => 0, 'fail' => $fail + $currentFail, 'failRows' => $failRows, 'failSummary' => $failSummary];
            }

            // 阶段B：查询数据库已存在的 NCI（用于统计 coveredCount 覆盖条数）
            $nciList = array_column($dedupBatch, 'nci');
            $existingCount = Db::name(self::TABLE_NAME)
                ->where('nci', 'in', $nciList)
                ->count();
            $covered = $existingCount;  // 命中唯一索引的记录数即为覆盖条数

            // 阶段C：批量插入（REPLACE 模式）+ 兜底降级
            // 使用 REPLACE INTO 或 ON DUPLICATE KEY UPDATE 由唯一索引 uk_nci 触发覆盖更新
            Db::startTrans();
            try {
                // ThinkPHP 5.1 insertAll 第二参数 $replace=true 启用 REPLACE INTO
                // 命中唯一索引 uk_nci 时：先 DELETE 旧记录，再 INSERT 新记录
                Db::name(self::TABLE_NAME)->insertAll($dedupBatch, true);
                Db::commit();
                $success = count($dedupBatch);
            } catch (\Exception $e) {
                Db::rollback();
                // 批量失败降级为逐条插入（仍使用 REPLACE 模式）
                $covered = 0;  // 重置覆盖计数，逐条插入时重新统计
                foreach ($dedupBatch as $item) {
                    try {
                        $existed = Db::name(self::TABLE_NAME)->where('nci', $item['nci'])->find();
                        Db::name(self::TABLE_NAME)->insert($item, true);
                        $success++;
                        if ($existed) $covered++;
                    } catch (\Exception $e2) {
                        // 仅系统错误才标记失败（唯一冲突已被 REPLACE 处理，不会到此分支）
                        $failRows[] = array_merge($item, ['fail_reason' => '系统错误']);
                        $failSummary['系统错误'] = ($failSummary['系统错误'] ?? 0) + 1;
                        $currentFail++;
                    }
                }
            }

            // 缓存预热：5g_cell:{nci}，nci 为字符串
            foreach ($dedupBatch as $item) {
                $cacheKey = self::CACHE_PREFIX . $item['nci'];
                Cache::store('redis')->set($cacheKey, json_encode($item), 86400);
            }

        } catch (\Exception $e) {
            foreach ($batch as $item) {
                $failRows[] = array_merge($item, ['fail_reason' => '系统错误']);
                $failSummary['系统错误'] = ($failSummary['系统错误'] ?? 0) + 1;
                $currentFail++;
            }
        }

        return [
            'success' => $success,
            'covered' => $covered,
            'fail' => $fail + $currentFail,
            'failRows' => $failRows,
            'failSummary' => $failSummary,
        ];
    }

    /**
     * 5G 行级校验
     * 注意：NCI 校验使用字符串比较，不使用 == 防止 PHP 隐式转换
     */
    private function validateRow($row)
    {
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
     */
    private function mapRowToStation($cells, $userId, $isPublic)
    {
        $uid = $isPublic ? 0 : $userId;
        $gnbid = intval($cells[7] ?? 0);           // 第8列 GNBID（≤16777215，可安全 intval）
        $cellid = intval($cells[8] ?? 0);          // 第9列 CELLID（≤4095，可安全 intval）

        // ★ 关键：第10列 NCI 必须按字符串接收，禁止 intval()
        $nciStr = isset($cells[9]) ? trim((string)$cells[9]) : '';
        if ($nciStr === '') {
            // 未填则由 GNBID × 4096 + CELLID 计算（bcmath，返回字符串）
            $nciStr = bcadd(bcmul($gnbid, 4096), $cellid);
        }

        $lng = floatval($cells[18] ?? 0);          // 第19列 经度
        $lat = floatval($cells[19] ?? 0);          // 第20列 纬度

        return [
            'user_id' => $uid,
            'site_code' => trim($cells[0] ?? ''),       // 第1列
            'site_name' => trim($cells[1] ?? ''),       // 第2列
            'cell_name' => trim($cells[2] ?? ''),       // 第3列
            'carrier' => trim($cells[3] ?? ''),         // 第4列
            'province' => trim($cells[4] ?? ''),        // 第5列
            'city' => trim($cells[5] ?? ''),            // 第6列
            'district' => trim($cells[6] ?? ''),        // 第7列
            'gnbid' => $gnbid,                          // 第8列
            'cellid' => $cellid,                        // 第9列
            'nci' => $nciStr,                           // 第10列，字符串存入 bigint unsigned 字段
            'band' => trim($cells[10] ?? ''),           // 第11列
            'arfcn_ssb' => intval($cells[11] ?? 0),     // 第12列
            'gscn' => intval($cells[12] ?? 0),          // 第13列
            'arfcn' => intval($cells[13] ?? 0),         // 第14列
            'pci' => intval($cells[14] ?? 0),           // 第15列
            'tac' => intval($cells[15] ?? 0),           // 第16列
            'network_mode' => trim($cells[16] ?? ''),   // 第17列
            'cover_type' => trim($cells[17] ?? ''),    // 第18列
            'lng' => $lng,                              // 第19列
            'lat' => $lat,                              // 第20列
            'geom' => Db::raw("ST_SRID(POINT({$lng}, {$lat}), 4326)"),
            'azimuth' => isset($cells[20]) ? floatval($cells[20]) : null,    // 第21列
            'mech_tilt' => isset($cells[21]) ? floatval($cells[21]) : null,  // 第22列
            'elec_tilt' => isset($cells[22]) ? floatval($cells[22]) : null,  // 第23列
            'ant_height' => isset($cells[23]) ? floatval($cells[23]) : null,// 第24列
            'remark' => isset($cells[24]) ? trim($cells[24]) : null,         // 第25列
            'status' => 'normal',
            'createtime' => time(),
            'updatetime' => time(),
        ];
    }

    private function writeFailFile($taskId, $failRows)
    {
        $fileName = $taskId . '_fail.xlsx';
        $filePath = ROOT_PATH . 'public' . DS . 'uploads' . DS . 'import_fail' . DS . $fileName;
        // OpenSpout Writer 写入失败行（含原始列 + "失败原因" 列）
        return '/uploads/import_fail/' . $fileName;
    }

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
```

> **5G 任务类与 4G 的关键差异点**：
> 1. **NCI 全程字符串**：`mapRowToStation` 中 `nci` 用 `(string)$cells[9]` 接收，禁止 `intval()`；数据库字段 `bigint unsigned`，PDO 自动转换
> 2. **bcmath 计算**：`nci = bcadd(bcmul($gnbid, 4096), $cellid)`，避免 PHP int 在 32 位系统溢出
> 3. **bccomp 比较**：`validateRow` 中 NCI 一致性校验使用 `bccomp` 而非 `==`，避免隐式类型转换导致的精度问题
> 4. **范围校验**：GNBID ∈ [0, 16777215]，CELLID ∈ [0, 4095]，NCI ∈ [0, 68719476735]
> 5. **去重字段**：仅文件内去重使用 `nci` 字符串比较；数据库已存在的记录由 REPLACE INTO 覆盖，不视为失败
> 6. **覆盖更新策略**：`insertAll($data, true)` 启用 REPLACE 模式，命中 uk_nci 唯一索引时自动覆盖
> 7. **表名常量化**：`self::TABLE_NAME` 便于统一维护
> 8. **PHP 扩展依赖**：必须启用 `bcmath` 扩展（`php -m | grep bcmath` 验证）
> 9. **字段索引对齐**：`mapRowToStation` 中字段索引严格按 6.4 节 5G Excel 模板顺序（含 province/city/district，无 bandwidth）

> **部署前自检**（5G 导入功能上线前必须验证）：
> ```php
> // 测试脚本：test_nci.php
> $gnbid = 16777215;  // 边界值
> $cellid = 4095;
> $nci = bcadd(bcmul($gnbid, 4096), $cellid);
> echo $nci;  // 应输出 68719476735，而非 -1 或截断值
> echo bccomp($nci, '68719476735') === 0 ? 'OK' : 'FAIL';

> // 验证 REPLACE INTO 覆盖逻辑
> // 先插入一条 nci=68719476735 的记录，再导入相同 nci 的新数据，验证旧记录被覆盖
> ```

#### 6.5.4 队列配置（think-queue）

安装依赖：
```bash
composer require topthink/think-queue
```

`application/extra/queue.php` 配置：
```php
return [
    'connector' => 'redis',
    'host' => '127.0.0.1',
    'port' => 6379,
    'password' => '',
    'select' => 1,           // 使用 Redis DB 1，与缓存隔离
    'expire' => 60,          // 任务过期时间（秒），防止死锁
    'default' => 'default',  // 默认队列名
];
```

启动队列进程（生产环境建议用 Supervisor 守护）：
```bash
# 单进程启动
php think queue:work --queue station_import --tries 1

# Supervisor 配置示例
[program:station_import]
command=php /path/to/project/think queue:work --queue station_import --tries 1
directory=/path/to/project
autostart=true
autorestart=true
user=www-data
numprocs=2          # 2 个并行进程，根据服务器性能调整
process_name=%(program_name)s_%(process_num)02d
```

> **队列名称**：`station_import`（4G/5G 共用同一队列，通过任务类名分发：`Queue::push(Station4gImport::class, $data, 'station_import')` vs `Queue::push(Station5gImport::class, $data, 'station_import')`）
> **重试次数**：`--tries 1`（导入任务不重试，失败直接标记 completed/failed，由用户修正后重新上传）
> **进程数**：建议 2~4 个，避免数据库压力过大
> **PHP 扩展依赖**：5G 导入需要 `bcmath` 扩展（`composer` 无需安装，PHP 自带，需在 `php.ini` 启用）

---

## 七、Android 端待修复项（供 Agent 知悉，非后端任务）

> 后端开发完成后，Android 端需配套修复以下问题以保证前后端字段一致：

### 7.1 `SpeedTestRecordDto` 字段对齐
当前 DTO 字段（downloadSpeed/uploadSpeed/packetLoss/operator/testServer）与实际 Entity 不符，需改为：
```kotlin
data class SpeedTestRecordDto(
    val local_id: Long? = null,
    val test_time: Long,
    val enb_id_or_gnb_id: Int?,
    val cell_id: Int?,
    val rsrp: Int?,
    val sinr: Float?,
    val rsrq: Int?,
    val rssi: Int?,
    val ip_address: String?,
    val latency: Float?,
    val jitter: Float?,
    val dl_rate: Float?,
    val ul_rate: Float?,
    val dl_rate_max: Float?,
    val ul_rate_max: Float?,
    val network_type: String?
)
```

### 7.2 `GpsRecordDto` 字段对齐
当前 DTO 有 accuracy/speed/bearing（Entity 无），缺 address_name/remark。需改为：
```kotlin
data class GpsRecordDto(
    val local_id: Long? = null,
    val address_name: String,
    val record_time: Long,
    val latitude: Double,
    val longitude: Double,
    val altitude: Double,
    val remark: String?
)
```

### 7.3 `SignalRecord` 新增同步机制
- Entity 新增 `synced: Boolean` 字段（迁移 v4→v5）
- `SignalRecordDao` 新增 `getUnsynced/markSynced`
- `SignalRepository` 新增 `uploadSignalRecords/getRemote`
- `ApiService` 新增 `uploadSignalRecords/getSignalRecords`

### 7.4 `MapViewModel` 新增 API

> **使用 ECI/NCI 单参数查询**，直接复用 Android 原生 API 返回值：
> - `CellIdentityLte.getCi()` → ECI（4G）
> - `CellIdentityNr.getNci()` → NCI（5G）
>
> 无需客户端拆分 enbid/cellid，避免反向计算公式错误。

```kotlin
fun fetchServingCell4g(eci: Int, callback: (BaseStation4G?) -> Unit)
fun fetchServingCell5g(nci: Long, callback: (BaseStation5G?) -> Unit)
```
对应 `ApiService`：
```kotlin
@GET("api/base_station_4g/by_cell")
suspend fun get4gByCell(@Query("eci") eci: Int): ApiResponse<BaseStation4G?>

@GET("api/base_station_5g/by_cell")
suspend fun get5gByCell(@Query("nci") nci: Long): ApiResponse<BaseStation5G?>
```

> **类型说明**：4G ECI 为 28bit（≤ 268,435,455），用 `Int` 即可；5G NCI 为 36bit（≤ 68,719,476,735），必须用 `Long`，否则会溢出。
>
> **DTO 同步修改**：`BaseStation4G` 新增 `eci: Int` 字段；`BaseStation5G` 新增 `nci: Long` 字段。
>
> **NCI 通过 URL Query 传输的精度保护**：
> - Retrofit 的 `@Query("nci") nci: Long` 会将 Long 转为字符串拼接到 URL（如 `?nci=2223630363`）
> - **必须确保 Retrofit 使用 `toString()` 而非科学计数法**：OkHttp 的 `HttpUrl` 默认使用 `Long.toString()`，不会出现科学计数法
> - 后端 ThinkPHP 接收时按字符串接收（见 4.2.4 NCI 大数强转 bigint 说明），避免 `intval()` 截断
> - **NCI 反序列化注意**：服务端 JSON 响应中 `nci` 字段必须返回**字符串类型**或数字字面量（如 `"nci": 68719476735`），客户端用 `Long` 解析时需确保 Gson/Moshi 配置支持大数字：
>   ```kotlin
>   // Moshi 示例：自动处理 Long
>   @JsonClass(generateAdapter = true)
>   data class BaseStation5G(
>       ...
>       val nci: Long  // Moshi 自动处理大数字
>   )
>   ```
> - **测试用例**：使用 NCI 边界值 `68719476735`（GNBID=16777215, CellID=4095）验证全链路无精度丢失

### 7.5 `SpeedTestManageViewModel.syncSelected/syncAllUnsynced`
移除 TODO 假实现，实际调用 `speedTestRepository.uploadSpeedTests(dtos)` 并根据响应 `markSynced`。

### 7.6 `GpsRecordManageViewModel.syncSelected/syncAllUnsynced`
同上。

### 7.7 `ApiResponse` 新增 `subCode` 字段

> **当前现状**：App 的 `ApiResponse<T>` 仅有 `code/msg/data` 三个字段，不读取后端 `sub_code`。
>
> **需修改为**（见第二章 ApiResponse 定义）：
> ```kotlin
> data class ApiResponse<T>(
>     val code: Int,
>     @SerializedName("sub_code") val subCode: Int? = null,  // 新增
>     val msg: String,
>     val data: T? = null
> ) {
>     fun isSuccess(): Boolean = code == 1
> }
> ```
>
> **业务层适配**：所有 `catch (e: Exception)` 返回 null/false 的地方，应改为读取 `response.subCode` 做精准提示：
> - `1020` → 触发 token 自动刷新重试
> - `1010` → 提示"账号已在其他设备登录"
> - `3001` → 提示"当前有导入任务进行中"
> - 其他 → 直接 `Toast(response.msg)`

### 7.8 新增 Token 双 Token 机制（access_token + refresh_token）

> **当前现状**：App 登录后仅存储 `token` 一个字段，无 refresh_token，无 401 自动重试。
>
> **需修改**：
> 1. `LoginResponse` DTO 新增 `refresh_token: String?` 字段
> 2. `UserRepository.saveAuth()` 同时持久化 `refresh_token`
> 3. 新增 `ApiService.refreshToken()` 接口：`POST api/user/refresh_token`
> 4. 新增 OkHttp `TokenInterceptor`：响应 `sub_code=1020` 时自动用 refresh_token 刷新并重试（见 8.2.7）
> 5. `sub_code=1021`（refresh_token 过期）时清除 token 跳登录页

### 7.9 新增设备绑定/解绑接口调用

> **当前现状**：App 完全未实现设备绑定，`device_id` 仅本地展示，不上报后端。
>
> **需修改**：
> 1. `DeviceIdGenerator.generate(context)` 在应用启动时调用一次，缓存到 `EncryptedSharedPreferences`
> 2. `LoginRequest` DTO 新增 `device_id: String` 字段，登录时上报
> 3. `ApiService` 新增：
>    - `POST api/user/bind_device`（绑定设备）
>    - `POST api/user/unbind_device`（解绑设备，需验证码二次确认）
> 4. `UserInfoResponse` 新增 `device_id: String?` 字段（回显当前绑定设备）
> 5. 在「用户中心」界面新增"设备管理"入口，展示当前绑定设备 ID + 解绑按钮

### 7.10 新增加密传输机制（RSA + AES 混合加密）

> **当前现状**：App 所有请求明文 + HTTPS，无任何加密/签名机制。
>
> **需修改**：
> 1. `ApiService` 新增 `GET api/common/public_key` 获取 RSA 公钥
> 2. 请求拦截器：对非白名单接口的请求体用 AES 加密，AES 密钥用 RSA 公钥加密后放入 header
> 3. 响应拦截器：解密响应体
> 4. 白名单接口（不加密）：`login`、`register`、`public_key`、`import`、`export_template`
> 5. 详见第八章 8.1 节加密方案

### 7.11 `SignalRepository` 接入远程同步

> **当前现状**：`ApiService` 已定义 `uploadSignalRecords`/`getSignalRecords`，但 `SignalRepository` 未注入 `ApiService`，仅本地存储。
>
> **需修改**：
> 1. `SignalRepository` 注入 `ApiService`
> 2. 新增 `uploadSignalRecords(list)` 和 `getRemote(params)` 方法
> 3. `SignalRecordDao` 新增 `getUnsynced()` / `markSynced(ids)` 方法
> 4. 在「信号采集记录管理」界面新增同步按钮（参考测速记录同步逻辑）

### 7.12 `by_cell` 接口实际调用

> **当前现状**：`ApiService` 定义了 `get4gByCell`/`get5gByCell`，但参数为 `enbid: Int, cellid: Int`（双参数），且未被任何 Repository/ViewModel 调用。
>
> **需修改**（按 spec2.md 设计改为 ECI/NCI 单参数）：
> ```kotlin
> @GET("api/base_station_4g/by_cell")
> suspend fun get4gByCell(@Query("eci") eci: Int): ApiResponse<BaseStation4G?>
>
> @GET("api/base_station_5g/by_cell")
> suspend fun get5gByCell(@Query("nci") nci: Long): ApiResponse<BaseStation5G?>
> ```
> 在 `MapViewModel` 中调用，用于基站拉线功能。

### 7.13 `BaseStation4G`/`BaseStation5G` DTO 字段对齐

> **当前现状**：App 的 `BaseStation4G` 缺少 `province/city/district` 字段（4G 表已新增），`BaseStation5G` 缺少 `nci` 字段。
>
> **需修改**（与 11.2 节"数值字段统一原生数字类型"一致）：
> ```kotlin
> data class BaseStation4G(
>     // ... 现有字段 ...
>     val province: String = "",   // 新增
>     val city: String = "",       // 新增
>     val district: String = "",   // 新增
>     val eci: Int = 0,            // 新增（28bit，Int 范围内）
> )
>
> data class BaseStation5G(
>     // ... 现有字段 ...
>     val nci: Long = 0L,          // 新增（36bit，必须用 Long）
> )
> ```
> > **注意**：后端返回数值字段统一为原生数字类型（见 11.2 节），App DTO 中 ECI 用 `Int`、NCI 用 `Long`，与 7.4 节 ApiService 参数类型一致。
> > **NCI 精度保护**：Android 的 `Long` 为 64 位，可完整承载 36bit NCI，无需字符串中转。

### 7.14 前后端修改优先级

| 优先级 | 修改项 | 说明 |
|--------|--------|------|
| P0 | 7.1~7.4 字段对齐 | 不改无法对接 |
| P0 | 7.7 ApiResponse 新增 subCode | 不改无法接收错误码 |
| P0 | 7.12 by_cell 接口改为 ECI/NCI | 不改拉线功能无法使用 |
| P1 | 7.8 双 Token 机制 | 不改 token 过期后需重新登录 |
| P1 | 7.9 设备绑定 | 不改无法实现设备绑定安全校验 |
| P1 | 7.13 4G DTO 新增省市区 | 不改 4G 地区筛选数据缺失 |
| P2 | 7.10 加密传输 | 安全增强，不改可先用 HTTPS |
| P2 | 7.11 SignalRepository 同步 | 信号采集记录云同步 |

---

## 八、安全机制

### 8.1 非对称加密传输（RSA + AES 混合加密）

> 所有需要保护的接口请求体和响应体均采用 **RSA + AES 混合加密**，防止中间人窃听。
> 登录接口、公钥获取接口、大文件上传/下载接口不加密，其余接口默认加密（可配置白名单）。
>
> **白名单场景分类**：
> | 白名单接口 | 原因 |
> |----------|------|
> | `api/common/public_key` | 加密前置接口，无密钥可用 |
> | `api/user/login`、`api/user/register` | 客户端未登录，无 token |
> | `api/base_station_4g/import`、`api/base_station_5g/import` | 大文件上传，加密性能损耗过大 |
> | `api/base_station_4g/export_template`、`api/base_station_5g/export_template` | Excel 模板下载 |
> | 图片/文件下载类接口 | 大数据流，明文传输依赖 HTTPS 保护 |

#### 8.1.1 加密方案

| 阶段 | 算法 | 说明 |
|------|------|------|
| 公钥分发 | RSA-2048 | 后端生成 RSA 密钥对，客户端预置/动态获取公钥 |
| 会话密钥 | AES-128-CBC | 客户端每次请求随机生成 16 字节 AES 密钥 + 16 字节 IV |
| 业务数据加密 | AES-128-CBC + PKCS7Padding | AES 加密请求体明文 |
| 密钥加密 | RSA-2048 (公钥加密) | RSA 加密 AES 密钥 + IV |
| 签名（可选） | RSA-2048 (私钥签名) | 响应体可选 RSA 签名，客户端用公钥验签 |

#### 8.1.2 请求结构（加密后）

```json
{
  "enc_key": "base64(RSA公钥加密(AES密钥+IV))",
  "enc_data": "base64(AES加密(JSON请求体))",
  "timestamp": 1784381704,
  "nonce": "a1b2c3d4e5f6g7h8"
}
```

> `enc_key` = Base64 编码后的 RSA 密文（前 16 字节 AES key，后 16 字节 IV，共 32 字节明文）
> `enc_data` = Base64 编码后的 AES 密文（原始 JSON 请求体字符串）
> `timestamp` = 请求时间戳（秒级），用于防重放
> `nonce` = 客户端生成的 16 字节随机字符串，防止相同 timestamp 重放

**timestamp 时间戳校验规则**（防重放）：
- 后端接收到请求时获取服务器当前时间戳 `server_ts = time()`
- 计算 `diff = abs(server_ts - timestamp)`
- **允许误差范围 ±300 秒（5 分钟）**，超出返回 `sub_code=1024`（请求已过期）
- 若 `timestamp` 字段缺失或非数字，返回 `sub_code=1002`（参数非法）
- 同时校验 `nonce` 是否在 Redis 中存在（key: `nonce:{nonce}`，TTL 600 秒）：
  - 存在 → 重复请求，返回 `sub_code=1025`（重复请求）
  - 不存在 → 写入 Redis，TTL=600s（覆盖 timestamp 5 分钟有效期的两倍冗余）

#### 8.1.3 响应结构（加密后）

```json
{
  "enc_data": "base64(AES加密(JSON响应体))",
  "sign": "base64(RSA私钥签名(SHA256(响应体明文)))"
}
```

> `enc_data` = Base64 编码后的 AES 密文（使用请求中同一 AES 密钥 + IV 加密）
> `sign` = Base64 编码后的 RSA 签名（可选，敏感接口必须验签）

#### 8.1.4 公钥获取接口（不加密）

`GET /api/common/public_key`

响应：
```json
{
  "code": 1,
  "msg": "success",
  "data": {
    "public_key": "-----BEGIN PUBLIC KEY-----\nMIIBIjANBgkqhkiG9w0BAQEFAAOCA...",
    "key_id": "key_20260719",
    "expire_time": 1786973704
  }
}
```

> 客户端首次启动或 key 过期时调用此接口获取最新 RSA 公钥，缓存到本地。
> 公钥轮换周期建议 30~90 天，key_id 用于标识当前使用的密钥版本。
> 客户端也可预置一份默认公钥，首次网络不可用时仍可加密通信。

#### 8.1.5 后端中间件实现

新增 `EncryptionMiddleware`（`application/api/middleware/EncryptionMiddleware.php`），在路由前后处理加密解密：

```php
<?php
namespace app\api\middleware;

use think\Cache;
use think\Config;

class EncryptionMiddleware
{
    // 不需要加密的接口白名单（请求和响应均不加密）
    protected $whitelist = [
        'api/common/public_key',
        'api/user/login',
        'api/user/register',
        'api/user/refresh_token',
        // 大文件上传/下载接口（明文传输，依赖 HTTPS 保护）
        'api/base_station_4g/import',
        'api/base_station_5g/import',
        'api/base_station_4g/export_template',
        'api/base_station_5g/export_template',
    ];

    // timestamp 允许误差范围（秒）
    const TIMESTAMP_TOLERANCE = 300;
    // nonce 缓存时长（秒，覆盖 timestamp 两倍冗余）
    const NONCE_TTL = 600;

    public function handle($request, \Closure $next)
    {
        $path = $request->path();
        // 白名单接口直接放行（明文传输）
        if (in_array($path, $this->whitelist)) {
            return $next($request);
        }

        // 显式初始化加密相关变量，避免后续分支报未定义错误
        $aesKey = null;
        $iv = null;
        $shouldEncryptResponse = false;

        // 1. 解密请求体
        $body = json_decode($request->getContent(), true);
        if (isset($body['enc_key']) && isset($body['enc_data'])) {
            // 1.1 校验 timestamp
            if (!isset($body['timestamp']) || !is_numeric($body['timestamp'])) {
                return json(['code' => 0, 'sub_code' => 1002, 'msg' => '参数非法：timestamp 缺失'])
                    ->code(400);
            }
            $clientTs = (int)$body['timestamp'];
            $serverTs = time();
            if (abs($serverTs - $clientTs) > self::TIMESTAMP_TOLERANCE) {
                return json(['code' => 0, 'sub_code' => 1024, 'msg' => '请求已过期，请检查设备时间'])
                    ->code(401);
            }

            // 1.2 校验 nonce 防重放
            if (!isset($body['nonce']) || strlen($body['nonce']) < 8) {
                return json(['code' => 0, 'sub_code' => 1002, 'msg' => '参数非法：nonce 缺失'])
                    ->code(400);
            }
            $nonceKey = 'nonce:' . $body['nonce'];
            if (Cache::store('redis')->has($nonceKey)) {
                return json(['code' => 0, 'sub_code' => 1025, 'msg' => '重复请求，疑似重放攻击'])
                    ->code(401);
            }
            Cache::store('redis')->set($nonceKey, 1, self::NONCE_TTL);

            // 1.3 RSA 解密 AES key + IV
            $privateKey = Config::get('encryption.private_key');
            $aesKeyIv = '';
            if (!openssl_private_decrypt(
                base64_decode($body['enc_key']),
                $aesKeyIv,
                $privateKey
            )) {
                return json(['code' => 0, 'sub_code' => 1005, 'msg' => '加密密钥解析失败'])
                    ->code(401);
            }
            if (strlen($aesKeyIv) !== 32) {
                return json(['code' => 0, 'sub_code' => 1005, 'msg' => 'AES 密钥长度异常'])
                    ->code(401);
            }
            $aesKey = substr($aesKeyIv, 0, 16);
            $iv = substr($aesKeyIv, 16, 16);

            // 1.4 AES 解密原始 JSON
            $plain = openssl_decrypt(
                base64_decode($body['enc_data']),
                'AES-128-CBC',
                $aesKey,
                OPENSSL_RAW_DATA,
                $iv
            );
            if ($plain === false) {
                return json(['code' => 0, 'sub_code' => 1005, 'msg' => '请求数据解密失败'])
                    ->code(401);
            }
            // 替换请求 input
            $request->withHeader('Content-Type', 'application/json');
            $request->content = $plain;
            // 标记响应需要加密
            $shouldEncryptResponse = true;
        } else {
            // 非白名单接口但请求未加密 → 拒绝访问
            return json([
                'code' => 0,
                'sub_code' => 1005,
                'msg' => '请求必须加密'
            ])->code(401);
        }

        // 2. 执行业务
        $response = $next($request);

        // 3. 加密响应体（仅在请求已解密时加密）
        if ($shouldEncryptResponse && $aesKey !== null && $iv !== null) {
            $data = $response->getContent();
            $encData = base64_encode(openssl_encrypt(
                $data,
                'AES-128-CBC',
                $aesKey,
                OPENSSL_RAW_DATA,
                $iv
            ));
            // RSA 签名（敏感接口必须）
            $privateKey = Config::get('encryption.private_key');
            openssl_sign($data, $signature, $privateKey, OPENSSL_ALGO_SHA256);
            $encryptedResponse = [
                'enc_data' => $encData,
                'sign' => base64_encode($signature),
            ];
            return $response->content(json_encode($encryptedResponse, JSON_UNESCAPED_UNICODE));
        }

        return $response;
    }
}
```

> **关键修复点**：
> 1. **变量初始化**：`$aesKey`、`$iv`、`$shouldEncryptResponse` 显式初始化为 `null`/`false`，避免白名单分支或解密失败分支后续访问未定义变量
> 2. **响应加密条件**：使用 `$shouldEncryptResponse` 标志位决定是否加密响应，白名单接口直接返回明文
> 3. **非白名单强制加密**：未加密请求若不在白名单中，直接返回 `sub_code=1005`（拒绝明文请求）
> 4. **timestamp 校验**：服务端时间戳 ±300 秒误差范围，超出拒绝；缺失或非数字返回 1002
> 5. **nonce 防重放**：使用 Redis SETNX + TTL 600 秒，防止相同 nonce 重放
> 6. **解密失败处理**：每个解密步骤都校验返回值，失败立即返回 1005

注册到 `application/api/middleware.php`：
```php
return [
    \app\api\middleware\SnakeToCamel::class,
    \app\api\middleware\EncryptionMiddleware::class,
];
```

#### 8.1.6 Android 端实现要点

- App 启动时调用 `/api/common/public_key` 获取公钥，缓存到 `EncryptedSharedPreferences`
- 预置 fallback 公钥，无网络时使用
- 每次请求随机生成 AES-128 key + IV，RSA 公钥加密后放入 `enc_key`
- **timestamp**：每次请求生成 `System.currentTimeMillis() / 1000`（秒级），与服务端误差 ±300 秒内
- **nonce**：每次请求生成 16 字节随机十六进制字符串（`UUID.randomUUID().toString().replace("-", "").take(16)`）
- **时间同步**：App 启动时记录服务端时间差 `serverTimeOffset = serverTime - localTime`，请求时使用 `localTime + serverTimeOffset`，避免设备时间偏差
- 解密响应时用同一 AES key + IV，验签用公钥验证 `sign`
- **大文件接口不加密**：Excel 导入、模板下载、图片上传/下载直接走明文传输，依赖 HTTPS 保护，OkHttp Interceptor 中需根据 URL 跳过加密逻辑：

```kotlin
class EncryptionInterceptor : Interceptor {
    // 不加密的接口路径匹配前缀
    private val plaintextPaths = listOf(
        "/api/common/public_key",
        "/api/user/login",
        "/api/user/register",
        "/api/user/refresh_token",
        "/api/base_station_4g/import",
        "/api/base_station_5g/import",
        "/api/base_station_4g/export_template",
        "/api/base_station_5g/export_template"
    )

    override fun intercept(chain: Interceptor.Chain): Response {
        val request = chain.request()
        val path = request.url.encodedPath
        // 白名单接口直接放行
        if (plaintextPaths.any { path.startsWith(it) }) {
            return chain.proceed(request)
        }
        // 其他接口加密
        val encryptedRequest = encryptRequest(request)
        val response = chain.proceed(encryptedRequest)
        return decryptResponse(response)
    }
}
```

---

### 8.2 Token 过期与刷新机制（双 Token）

> 采用 **access_token + refresh_token** 双 Token 机制，兼顾安全性与用户体验。

#### 8.2.1 Token 类型与有效期

| Token 类型 | 存储位置 | 有效期 | 用途 |
|-----------|---------|--------|------|
| access_token | Header: Authorization | **2 小时** | 访问业务接口，过期需刷新 |
| refresh_token | 响应 data 中（App 本地加密存储） | **30 天** | 刷新 access_token，过期需重新登录 |

#### 8.2.2 登录响应

`POST /api/user/login`

```json
{
  "code": 1,
  "msg": "success",
  "data": {
    "access_token": "eyJhbGciOiJIUzI1NiIsInR5cCI6IkpXVCJ9...",
    "refresh_token": "eyJhbGciOiJIUzI1NiIsInR5cCI6IkpXVCJ9...",
    "expires_in": 7200,
    "token_type": "Bearer",
    "userId": 1,
    "username": "admin",
    "nickname": "网优工程师",
    "isVip": 1,
    "vipExpiretime": 1784381704,
    "deviceId": "F98C74A0F605A9A5"
  }
}
```

> `expires_in` = access_token 有效秒数（7200 = 2 小时）
> JWT Payload 中 `exp` 字段对应真实过期时间戳

#### 8.2.3 刷新 Token（不加密，或用 refresh_token 自身加密）

`POST /api/user/refresh_token`

请求体：
```json
{ "refresh_token": "xxxx", "device_id": "F98C74A0F605A9A5" }
```

响应：
```json
{
  "code": 1,
  "msg": "success",
  "data": {
    "access_token": "新的access_token...",
    "refresh_token": "新的refresh_token...",
    "expires_in": 7200
  }
}
```

> **刷新规则**：
> - access_token 过期前 5 分钟可主动刷新（提前刷新避免请求失败）
> - access_token 过期后 7 天内可用 refresh_token 刷新
> - refresh_token 过期（30 天）必须重新登录
> - 每次刷新返回新的 refresh_token（滚动刷新，旧 token 加入黑名单）
> - refresh_token 只能使用一次
>
> **device_id 一致性校验**（重要）：
> - 请求体必传 `device_id`，与 refresh_token 解析出的 `user_id` 在 fa_user 表中绑定的 device_id 进行比对
> - 不一致返回 `sub_code=1026`（设备 ID 不一致），并将该 refresh_token 加入黑名单（疑似 token 被盗用）
> - 校验通过后，新签发的 access_token/refresh_token 中 `device_id` 字段保持一致
> - 新 JWT Payload（与 4.1 节登录返回的 Payload 结构一致）：`{ "user_id": 1, "username": "zhangsan", "is_vip": 1, "device_id": "F98C74A0F605A9A5", "exp": ... }`

#### 8.2.4 Token 黑名单（Redis）

| Key | Value | TTL | 说明 |
|-----|-------|-----|------|
| `token_blacklist:access:{token}` | `1` | access_token 剩余有效期 | 用户主动登出/修改密码时加入 |
| `token_blacklist:refresh:{token}` | `1` | refresh_token 剩余有效期 | refresh_token 使用后加入黑名单（滚动刷新） |
| `user_token_kick:{user_id}` | `时间戳` | 30 天 | 强制所有 token 失效（修改密码、设备切换时） |

#### 8.2.5 登出接口

`POST /api/user/logout`

请求体：
```json
{ "refresh_token": "xxxx" }
```

响应：`{ "code": 1, "msg": "登出成功", "data": null }`

> 登出后将 access_token 和 refresh_token 均加入 Redis 黑名单。

#### 8.2.6 Token 相关错误码处理

> Token 相关错误码定义见 [第二章 标准 sub_code 错误码枚举 - 二、Token 与设备安全错误（1020~1029）](#标准-sub_code-错误码枚举全文统一单一来源)。

**Android 端按 `sub_code` 分流处理**：

| sub_code | 客户端处理 |
|----------|-----------|
| 1005 | 跳登录页 |
| 1020 | 自动用 refresh_token 刷新 |
| 1021 | 跳登录页，提示重新登录 |
| 1022 | 跳登录页 |
| 1023 | 弹窗提示"账号已在其他设备登录"，跳登录页 |
| 1026 | 跳登录页，提示"设备 ID 不一致，请重新登录" |

#### 8.2.7 Android 端 Token 自动刷新实现

```kotlin
// OkHttp Interceptor 中处理 401/1020 自动刷新
class TokenInterceptor : Interceptor {
    override fun intercept(chain: Interceptor.Chain): Response {
        val request = chain.request()
        var response = chain.proceed(request)

        if (response.code == 401 || isTokenExpired(response)) {
            // 刷新时必须携带当前设备 device_id（与登录时一致）
            val newToken = refreshTokenSync(
                refreshToken = SessionManager.refreshToken,
                deviceId = DeviceIdGenerator.generate(context)
            )  // 同步刷新，带互斥锁防并发刷新
            if (newToken != null) {
                // 用新 token 重试原请求
                val newRequest = request.newBuilder()
                    .header("Authorization", "Bearer $newToken")
                    .build()
                response.close()
                response = chain.proceed(newRequest)
            } else {
                // 刷新失败，跳登录
                EventBus.post(TokenExpiredEvent())
            }
        }
        return response
    }
}
```

> **Android 端 device_id 处理要点**：
> - `DeviceIdGenerator.generate(context)` 在应用启动时调用一次，缓存到 `EncryptedSharedPreferences`
> - 登录、刷新 token、绑定设备接口必须使用同一份缓存的 device_id
> - **绝不在每次请求时重新生成**（性能损耗 + 可能因系统状态变化导致不一致）
> - 设备 ID 变化检测：每次 App 启动时比对缓存值与新生成值，若不同则强制登出（极端 OTA 情况）

---

### 8.3 设备绑定全链路校验

> 防止 token 被盗用至其他设备：登录 → 鉴权接口请求 → 刷新 token 全链路校验 device_id 一致性。

#### 8.3.1 校验流程图

```
登录（提交 device_id）
  ↓
JWT 中携带 device_id
  ↓
每次请求业务接口
  ↓
鉴权中间件解析 JWT 中的 device_id
  ↓
比对 fa_user 表中当前 user_id 绑定的 device_id
  ↓ 不一致
返回 sub_code=1026（设备 ID 不一致）
  ↓ 一致
放行业务请求
  ↓
token 过期 → 刷新（提交 device_id）
  ↓
校验 refresh_token 中 user_id + 请求 device_id 一致性
  ↓ 不一致
加入黑名单 + 返回 1026
```

#### 8.3.2 鉴权中间件实现

新增 `DeviceCheckMiddleware`（`application/api/middleware/DeviceCheckMiddleware.php`），所有需登录的接口走该中间件：

```php
<?php
namespace app\api\middleware;

use think\Cache;
use think\Db;

class DeviceCheckMiddleware
{
    // 不需要 device_id 校验的接口（登录、注册、公钥获取、刷新token 自身校验）
    protected $skipList = [
        'api/common/public_key',
        'api/user/login',
        'api/user/register',
        'api/user/refresh_token',  // 刷新 token 自身在 8.2.3 中已校验
    ];

    public function handle($request, \Closure $next)
    {
        $path = $request->path();
        if (in_array($path, $this->skipList)) {
            return $next($request);
        }

        // 1. 从 Authorization Header 解析 JWT
        $token = $request->header('Authorization');
        $token = str_replace('Bearer ', '', $token);
        if (!$token) {
            return json(['code' => 0, 'sub_code' => 1005, 'msg' => '未登录'])->code(401);
        }

        // 2. 解析 JWT payload（假设已通过 TokenMiddleware 验签）
        $payload = $request->jwtPayload;  // 由前置 TokenMiddleware 注入
        if (!isset($payload['device_id']) || !isset($payload['user_id'])) {
            return json(['code' => 0, 'sub_code' => 1005, 'msg' => 'Token 信息不完整'])->code(401);
        }

        // 3. 校验 device_id 格式
        $jwtDeviceId = $payload['device_id'];
        if (!preg_match('/^[A-F0-9]{16}$/', $jwtDeviceId)) {
            return json(['code' => 0, 'sub_code' => 1002, 'msg' => 'device_id 格式非法'])->code(401);
        }

        // 4. 查询 fa_user 表中当前用户绑定的 device_id
        $user = Db::name('user')
            ->where('id', $payload['user_id'])
            ->field('id, device_id, status')
            ->find();
        if (!$user || $user['status'] !== 'normal') {
            return json(['code' => 0, 'sub_code' => 1005, 'msg' => '用户不存在或已禁用'])->code(401);
        }

        // 5. 比对 device_id 一致性
        if (empty($user['device_id'])) {
            // 账号未绑定设备（异常情况，可能解绑后旧 token 仍在使用）
            return json(['code' => 0, 'sub_code' => 1011, 'msg' => '设备未绑定，请重新登录'])->code(401);
        }
        if ($user['device_id'] !== $jwtDeviceId) {
            // device_id 不一致：token 被盗用，或账号已在其他设备登录
            // 将当前 token 加入黑名单
            $ttl = $payload['exp'] - time();
            if ($ttl > 0) {
                Cache::store('redis')->set('token_blacklist:access:' . $token, 1, $ttl);
            }
            return json([
                'code' => 0,
                'sub_code' => 1026,
                'msg' => '设备 ID 不一致，疑似 token 被盗用，请重新登录'
            ])->code(401);
        }

        // 6. 校验 token 是否在黑名单
        if (Cache::store('redis')->has('token_blacklist:access:' . $token)) {
            return json(['code' => 0, 'sub_code' => 1022, 'msg' => 'Token 已被注销'])->code(401);
        }

        // 7. 注入 user_id 到 request，供业务层使用
        $request->userId = $payload['user_id'];
        $request->deviceId = $jwtDeviceId;

        return $next($request);
    }
}
```

注册到 `application/api/middleware.php`（顺序：SnakeToCamel → Encryption → Token → DeviceCheck）：
```php
return [
    \app\api\middleware\SnakeToCamel::class,
    \app\api\middleware\EncryptionMiddleware::class,
    \app\api\middleware\TokenMiddleware::class,        // JWT 验签
    \app\api\middleware\DeviceCheckMiddleware::class,  // 设备 ID 校验
];
```

#### 8.3.3 何时触发 device_id 失效

| 触发场景 | 处理方式 |
|---------|---------|
| 用户主动解绑设备 | fa_user.device_id 置空，当前 token 加入黑名单（强制重新登录），其他设备 token 因 device_id 不一致返回 1026 |
| 用户在其他设备登录 | 账号已绑定其他设备 → 返回 `sub_code=1010`（设备绑定冲突），需先在原设备或用户中心解绑后再登录新设备 |
| 修改密码 | 加入 `user_token_kick:{user_id}` 黑名单，强制所有设备下线 |
| 管理员后台禁用账号 | fa_user.status='hidden'，DeviceCheckMiddleware 直接拒绝 |
| token 过期刷新 | 8.2.3 中已校验 device_id 一致性 |

> **设备绑定流程说明**（与 4.1 节、9.2 用例 4 一致）：
> - 换设备登录时**不自动挤下线**，而是返回 `sub_code=1010` 提示"账号已在其他设备登录，请先解绑"
> - 用户需主动解绑旧设备（需短信/邮箱验证码二次确认）后，才能在新设备登录
> - `sub_code=1023`（被挤下线）错误码保留但当前业务流程不触发，预留给未来可能的"强制挤下线"功能

#### 8.3.4 后台基站数据上传/导入的设备校验

> 大文件上传接口（Excel 导入基站工参）虽在加密白名单中，但仍需通过 device_id 校验：

- 上传时通过 `Authorization` Header 携带 access_token
- `DeviceCheckMiddleware` 校验通过后，自动注入 `$request->userId` 和 `$request->deviceId`
- 上传的工参记录 `user_id` 自动填充为 `$request->userId`，标识数据归属
- 即使明文上传，依然通过 token + device_id 双重校验防止越权

---

## 九、验收测试用例

### 9.1 后端单元用例
1. 上传 1 条测速记录 → 查询 `fa_speed_test_record` 表存在该条 → 再次上传相同 `local_id` 不产生重复。
2. 调用 `GET /api/base_station_4g/list?lng=114.06&lat=22.54&radius=2000` 返回数量 > 0。
3. 调用 `GET /api/base_station_4g/by_cell?eci=107836889` 返回该小区经纬度（ECI=421234×256+45=107836889）。
4. 调用 `GET /api/base_station_5g/by_cell?nci=68719476735` 返回边界 NCI 小区数据（验证 bigint 无溢出）。
5. 未登录调用任意接口返回 `{ "code": 0, "sub_code": 1005, "msg": "未登录" }`。
6. **加密校验**：发送未加密的非白名单接口请求 → 返回 `sub_code=1005`；发送加密请求但 timestamp 偏差 > 300 秒 → 返回 `sub_code=1024`；相同 nonce 重放 → 返回 `sub_code=1025`。
7. **device_id 校验**：登录时 device_id 格式非 `^[A-F0-9]{16}$` → 返回 `sub_code=1002`；用其他设备的 token 请求业务接口 → 返回 `sub_code=1026`；解绑设备后旧 token 请求 → 返回 `sub_code=1011`。
8. **公共数据保护**：使用 `user_id=0` 的公共基站 ID 调用 `/api/base_station_4g/delete` → 返回 `sub_code=1012`。
9. **异步导入-4G基本流程**：上传含 100 条有效数据的 4G Excel → `import` 接口立即返回 `task_id`（HTTP 响应 < 3s，非阻塞）→ 轮询 `import_progress`，进度从 0% → 100% → `import_result` 返回成功 100 条、失败 0 条 → 数据库新增 100 条，`geom` 字段非空，`eci` 计算正确。
10. **异步导入-错误数据跳过**：上传 100 行 Excel，其中 10 行缺少必填字段（lng/lat 为空）、5 行经纬度越界、3 行 ECI 重复（同一文件内重复） → 导入完成后成功 82 条、失败 18 条 → 失败 Excel 中 18 条记录的"错误原因"列分别对应"经纬度为空"、"经纬度越界"、"ECI重复(文件内)"。
11. **异步导入-覆盖更新**：先上传 100 条 ECI 为 1001~1100 的 4G 数据 → 再上传 50 条 ECI 为 1051~1100 的修正数据（lng/lat 已更新）→ 导入完成后成功 50 条、覆盖 50 条（`coveredCount=50`）、失败 0 条 → 数据库中 ECI=1051 的记录 lng/lat 为新值，原 1001~1050 的记录保持不变。
12. **异步导入-单用户并发控制**：用户 A 上传第一个文件（未完成）→ 立即上传第二个文件 → 第二个请求返回 `sub_code=3001`（存在进行中的导入任务）。
13. **异步导入-取消任务**：上传大文件后立即调用 `import_cancel` → 进度查询返回 `status=cancelled` → 数据库中仅插入取消前已提交的批次，后续数据不再写入。
14. **异步导入-5G NCI 精度**：上传 NCI 为 `68719476735`（边界值）的 5G 记录 → 数据库中 `nci` 字段值为 `68719476735`（bigint unsigned 存储，PDO 字符串参数自动转换，无溢出为负数或截断）。

### 9.2 前后端联调用例
1. App 登录后，测速记录列表点"批量同步" → 后端表新增对应条数 → App 本地 `synced=true`。
2. App 在地图页切换到当前位置 → 触发 4G/5G 基站加载 → 扇区图层渲染 → 当前服务小区拉线显示。
3. App 切换到卡槽2 → 卡槽2 服务小区的拉线绘制（按双卡 slot 区分）。
4. **设备绑定链路**：设备 A 登录 → 设备 B 用相同账号登录（提示需先解绑）→ 设备 A 解绑 → 设备 B 登录 → 设备 A 的旧 token 请求接口返回 `sub_code=1026`。
5. **token 刷新链路**：access_token 过期 → App 用 refresh_token + device_id 刷新 → 新 token 中 device_id 一致 → 业务接口正常访问。
6. **异步导入 UI 链路**：App 工参管理页选择 Excel → 上传 → 显示进度条（实时更新百分比）→ 完成后显示"成功 X 条，失败 Y 条" → 点击"下载失败明细"打开失败 Excel → 修改后重新上传成功。

---

## 十、部署与配置

### 10.1 FastAdmin 安装
1. 下载 FastAdmin 完整版，配置 Nginx + PHP 7.4 + MySQL 5.7+。
2. 导入本文档定义的 5 张业务表的 SQL（FastAdmin CRUD 命令生成或手工建表）。
3. 在后台"权限管理 → 菜单规则"添加对应菜单。
4. App 端 `RetrofitClient.kt` 的 `BASE_URL` 替换为实际域名。

### 10.2 数据导入（异步队列方式）

4G/5G 工参表数据量大（万级～百万级），统一采用 **think-queue + Redis 异步队列** 导入，避免阻塞 HTTP 请求超时。详见 [6.5 异步导入队列实现](#65-异步导入队列实现think-queue--redis)。

#### 10.2.1 推荐导入流程

**前台用户导入（Web/App上传Excel → 异步导入 → 轮询进度 → 查看结果 → 下载失败明细 → 修正后重新上传**

```
用户上传 Excel
    ↓
POST /api/base_station_4g/import
    ↓ 立即返回 task_id
    ↓
think-queue 队列消费（独立进程，不阻塞主进程）
    ↓
流式读取 + 行级校验 + 批量插入（500行/批）
    ↓
自动跳过无效/错误记录，累计失败明细
    ↓
Redis 实时更新进度（processed / 成功 / 失败 / 进度百分比
    ↓
完成 → GET /api/base_station_4g/import_result
返回：成功XXXX条，失败XXXX条 + 失败Excel下载链接
```

#### 10.2.2 关键配置

| 配置项 | 推荐值 | 说明 |
|-------|-------|------|
| 队列驱动 | Redis | 与缓存复用，高性能 |
| 批大小 | 500 行/批 | 性能与失败粒度平衡 |
| 单用户并发 | 1 个任务 | 避免数据库压力过大 |
| 文件大小限制 | 50MB | 对应约 50 万行级数据 |
| 进度保留时间 | 7 天 | Redis TTL 自动清理 |
| 失败明细保留 | 7 天 | 供用户下载修正后重新上传 |

#### 10.2.3 大数据量直导方案（千万级以上）

若数据量超过 100 万行（文件 > 50MB，建议：
1. **分批上传**：将 Excel 拆分为多个 50MB 以下的小文件，分别导入
2. **SQL 直导**：DBA 直接使用 `LOAD DATA INFILE` 批量导入，导入后执行：
   ```sql
   -- 同步空间坐标（导入时直接生成更高效，但 LOAD DATA 后再 UPDATE 也可）
   UPDATE fa_base_station_4g SET geom = ST_SRID(POINT(lng, lat), 4326) WHERE geom IS NULL;
   UPDATE fa_base_station_5g SET geom = ST_SRID(POINT(lng, lat), 4326) WHERE geom IS NULL;

   -- 若 Excel 中未包含 ECI/NCI 列，自动计算填充
   UPDATE fa_base_station_4g SET eci = enbid * 256 + cellid WHERE eci = 0 OR eci IS NULL;
   UPDATE fa_base_station_5g SET nci = gnbid * 4096 + cellid WHERE nci = 0 OR nci IS NULL;
   ```
3. **索引维护**：导入完成后确认索引状态正常：
   ```sql
   -- 检查空间索引是否生效
   EXPLAIN SELECT * FROM fa_base_station_4g WHERE MBRContains(...);
   ```

#### 10.2.4 Excel 模板说明

- 4G 表可选包含 `ECI` 列（若已包含，后端校验一致性；若未包含，由 `ENBID × 256 + CELLID` 自动计算填充）
- 5G 表可选包含 `NCI` 列（若已包含，后端校验一致性；若未包含，由 `GNBID × 4096 + CELLID` 自动计算填充）
- `ENBID`/`CELLID`/`GNBID` 列必须保留，便于后台筛选和维护
- **必须建立空间索引**（`SPATIAL INDEX sp_geom (geom)`），否则地理范围查询在百万数据下会超时
- **必须建立 ECI/NCI 唯一索引**（`uk_eci` / `uk_nci`），否则 `by_cell` 查询会全表扫描
- 导入完成后可通过随机抽查校验：`SELECT enbid, cellid, eci, eci DIV 256 AS enbid_calc, eci MOD 256 AS cellid_calc FROM fa_base_station_4g LIMIT 10;` 验证一致性

### 10.3 安全配置

1. **RSA 密钥生成**：
   ```bash
   # 生成 2048 位 RSA 私钥
   openssl genrsa -out private_key.pem 2048
   # 从私钥生成公钥
   openssl rsa -in private_key.pem -pubout -out public_key.pem
   ```
   密钥存放路径：`application/extra/encryption.php` 或 `config/encryption.php`，私钥绝不提交到代码仓库。

2. **Token 配置**（`application/extra/jwt.php` 或 FastAdmin 配置文件）：
   - `access_token_ttl` = 7200（2 小时）
   - `refresh_token_ttl` = 2592000（30 天）
   - `leeway` = 300（过期前 5 分钟可提前刷新）
   - `secret` = 随机字符串（不少于 32 位）

3. **Redis 配置**：确保 Redis 可用，用于：
   - Token 黑名单（登出/修改密码/刷新 token）
   - 接口限流计数
   - 基站查询缓存（by_cell）
   - 每日查询次数计数

4. **HTTPS 强制开启**：生产环境必须配置 HTTPS，加密传输作为第二层保护。
   Nginx 配置 `return 301 https://$server_name$request_uri;` 强制跳转。

5. **加密白名单配置**：登录、注册、公钥获取接口不加密，其余默认加密。
   大文件上传/下载接口可单独配置白名单（性能考虑）。

---

## 十一、附：API 字段命名与类型规范

### 11.1 字段命名规范（统一 camelCase）

- **数据库字段**：`snake_case`（如 `enb_id_or_gnb_id`、`site_name`、`cell_id`）
- **API JSON 字段**：**统一 `camelCase`**（如 `enbIdOrGnbId`、`siteName`、`cellId`）
- **Android Entity 字段**：`camelCase`（Kotlin 约定），通过 `@ColumnInfo(name = "...")` 映射到 snake_case 列名
- **Android DTO 字段**：**统一 `camelCase`**，与 API JSON 字段一致，Gson 自动映射

### 11.2 字段类型规范（统一原生数字类型）

- **所有数值字段统一以原生数字类型返回**（int/long/float/double），**不再强制转字符串**
  - `enbid`、`cellid`、`pci`、`tac`、`earfcn` 等 → int
  - `id` → long
  - `lng`、`lat`、`azimuth`、`altitude` 等 → double/float
- Android DTO 对应字段使用 `Int`、`Long`、`Double`、`Float` 等 Kotlin 原生类型，Gson 自动反序列化
- 空值字段返回 `null`，不返回空字符串 `""`（避免 Gson 解析空字符串为数字时崩溃）

### 11.3 全局响应中间件实现（snake_case → camelCase 自动转换）

后端**无需在每个 Model 中重写 getter/toArray**，通过全局中间件统一处理：

```php
<?php
// application/api/middleware/SnakeToCamel.php
namespace app\api\middleware;

class SnakeToCamel
{
    public function handle($request, \Closure $next)
    {
        $response = $next($request);
        $data = json_decode($response->getContent(), true);
        if (is_array($data)) {
            $data = $this->convertKeys($data);
            return $response->content(json_encode($data, JSON_UNESCAPED_UNICODE));
        }
        return $response;
    }

    private function convertKeys($arr)
    {
        $result = [];
        foreach ($arr as $key => $value) {
            $camelKey = preg_replace_callback('/_([a-z])/', function ($m) {
                return strtoupper($m[1]);
            }, $key);
            $result[$camelKey] = is_array($value) ? $this->convertKeys($value) : $value;
        }
        return $result;
    }
}
```

注册到 `application/api/middleware.php`：
```php
return [
    \app\api\middleware\SnakeToCamel::class,
];
```

> **优势**：
> - Model 层保持 FastAdmin 默认 `toArray()` 输出（snake_case + 原生类型），无需改动
> - 所有 API 响应自动转为 camelCase，与 Android DTO 对齐
> - 数值字段原生类型返回，避免字符串转换的隐患（空字符串/非数字崩溃）
> - 废弃旧文档中"数值返回字符串"的口径，前后端类型统一
