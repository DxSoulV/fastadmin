-- =============================================================================
-- File        : migration.sql
-- Project     : network-optimization-backend
-- Description : 数据库迁移脚本（基于 /workspace/spec2.md 第三章「数据库表设计」）
-- Spec Source : spec2.md §3.1 ~ §3.7
-- Engine      : InnoDB / utf8mb4
-- MySQL       : >= 5.7（SPATIAL INDEX + SRID 4326 需要 5.7 及以上）
-- Tables      :
--   1. fa_user                          （ALTER TABLE 扩展字段）
--   2. fa_base_station_4g               （CREATE TABLE，4G 工参表）
--   3. fa_base_station_5g               （CREATE TABLE，5G 工参表）
--   4. fa_speed_test_record             （CREATE TABLE，测速记录）
--   5. fa_gps_record                    （CREATE TABLE，卫星打点记录）
--   6. fa_signal_record                 （CREATE TABLE，信号采集记录）
--   7. fa_operation_log                 （CREATE TABLE，操作日志）
-- Conventions:
--   - 所有业务表前缀 fa_（FastAdmin 约定）
--   - 主键统一 `id bigint unsigned NOT NULL AUTO_INCREMENT PRIMARY KEY`
--   - 时间戳字段 `int unsigned NOT NULL DEFAULT 0`
--   - geom 字段 `point NOT NULL SRID 4326`
--   - 毫秒时间戳字段 `bigint`
-- =============================================================================

-- -----------------------------------------------------------------------------
-- 1. fa_user 扩展字段（spec2.md §3.1）
-- -----------------------------------------------------------------------------
-- FastAdmin 内置 fa_user 表已存在（id, username, nickname, password, salt,
-- token, email, mobile, avatar, ...），此处仅追加扩展字段。
-- 使用 ADD COLUMN IF NOT EXISTS（MySQL 8.0+ 支持；如 MySQL 5.7，请忽略 IF NOT EXISTS
-- 关键字，重复执行时由应用层捕获 1060 错误并跳过）。

ALTER TABLE `fa_user`
    ADD COLUMN IF NOT EXISTS `is_vip` tinyint(1) NOT NULL DEFAULT 0 COMMENT 'VIP 标识：0=普通用户，1=VIP 用户',
    ADD COLUMN IF NOT EXISTS `vip_expiretime` int unsigned NOT NULL DEFAULT 0 COMMENT 'VIP 到期时间戳（秒级，0=永久/未开通）',
    ADD COLUMN IF NOT EXISTS `device_id` varchar(64) NULL COMMENT '绑定设备唯一标识（16 位大写十六进制，正则 ^[A-F0-9]{16}$）',
    ADD COLUMN IF NOT EXISTS `device_bindtime` int unsigned NOT NULL DEFAULT 0 COMMENT '设备绑定时间戳（秒级）',
    ADD COLUMN IF NOT EXISTS `device_model` varchar(64) NULL COMMENT '设备型号（如 Xiaomi/Redmi K40 Pro）';

-- 设备 ID 索引（用于设备登录校验）
ALTER TABLE `fa_user`
    ADD INDEX IF NOT EXISTS `idx_device_id` (`device_id`) USING BTREE COMMENT '设备 ID 索引（设备登录校验）';


-- -----------------------------------------------------------------------------
-- 2. fa_base_station_4g（4G 工参表，spec2.md §3.2）
-- -----------------------------------------------------------------------------
-- 字段数：29（id + 28 业务/时间字段）
CREATE TABLE IF NOT EXISTS `fa_base_station_4g` (
    `id`          bigint unsigned NOT NULL AUTO_INCREMENT COMMENT '主键',
    `user_id`     int unsigned NOT NULL DEFAULT 0 COMMENT '上传用户 ID（0=系统导入的公共数据）',
    `site_code`   varchar(64) NOT NULL DEFAULT '' COMMENT '站址编号',
    `site_name`   varchar(128) NOT NULL DEFAULT '' COMMENT '站址名',
    `cell_name`   varchar(128) NOT NULL DEFAULT '' COMMENT '小区名',
    `carrier`     varchar(16) NOT NULL DEFAULT '' COMMENT '运营商（移动/联通/电信，或 00/01/11 标识）',
    `province`    varchar(32) NOT NULL DEFAULT '' COMMENT '省',
    `city`        varchar(32) NOT NULL DEFAULT '' COMMENT '市',
    `district`    varchar(32) NOT NULL DEFAULT '' COMMENT '区',
    `enbid`       int unsigned NOT NULL DEFAULT 0 COMMENT 'ENBID（= eci / 256，便于后台筛选）',
    `cellid`      int unsigned NOT NULL DEFAULT 0 COMMENT 'CELLID（= eci % 256，便于后台筛选）',
    `eci`         int unsigned NOT NULL DEFAULT 0 COMMENT 'ECI = ENBID×256 + CellID（28bit 全球小区标识，by_cell 查询主键）',
    `pci`         int NOT NULL DEFAULT 0 COMMENT 'PCI',
    `tac`         int NOT NULL DEFAULT 0 COMMENT 'TAC',
    `earfcn`      int NOT NULL DEFAULT 0 COMMENT 'EARFCN',
    `band`        varchar(16) NOT NULL DEFAULT '' COMMENT 'BAND（如 B1/B3/B5）',
    `bandwidth`   varchar(16) NOT NULL DEFAULT '' COMMENT '带宽（如 20M）',
    `cover_type`  varchar(16) NOT NULL DEFAULT '' COMMENT '覆盖类型（宏站/室分）',
    `lng`         decimal(10,6) NOT NULL DEFAULT 0.000000 COMMENT '经度（WGS84）',
    `lat`         decimal(10,6) NOT NULL DEFAULT 0.000000 COMMENT '纬度（WGS84）',
    `geom`        point NOT NULL SRID 4326 COMMENT '空间坐标点（用于空间索引，lng/lat 同步更新）',
    `azimuth`     decimal(6,2) NOT NULL DEFAULT 0.00 COMMENT '方位角（°）',
    `mech_tilt`   decimal(6,2) NOT NULL DEFAULT 0.00 COMMENT '机械倾角',
    `elec_tilt`   decimal(6,2) NOT NULL DEFAULT 0.00 COMMENT '电子倾角',
    `ant_height`  decimal(6,2) NOT NULL DEFAULT 0.00 COMMENT '天线挂高（m）',
    `remark`      text NULL COMMENT '备注',
    `status`      enum('normal','hidden') NOT NULL DEFAULT 'normal' COMMENT '状态：normal=正常，hidden=隐藏（FastAdmin 标准）',
    `createtime`  int unsigned NOT NULL DEFAULT 0 COMMENT '创建时间戳（秒级）',
    `updatetime`  int unsigned NOT NULL DEFAULT 0 COMMENT '更新时间戳（秒级）',
    PRIMARY KEY (`id`) USING BTREE,
    INDEX `idx_enbid_cellid` (`enbid`, `cellid`) USING BTREE COMMENT '后台按 ENBID+CELLID 筛选',
    INDEX `idx_carrier` (`carrier`) USING BTREE COMMENT '按运营商筛选',
    INDEX `idx_region` (`province`, `city`, `district`) USING BTREE COMMENT '按地区筛选',
    INDEX `idx_user_id` (`user_id`) USING BTREE COMMENT '按用户查询自己的工参数据',
    UNIQUE INDEX `uk_eci` (`eci`) USING BTREE COMMENT 'ECI 唯一索引，by_cell 查询主索引',
    SPATIAL INDEX `sp_geom` (`geom`) COMMENT '空间索引，百万级数据下地理范围查询毫秒级返回'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='4G 工参表';


-- -----------------------------------------------------------------------------
-- 3. fa_base_station_5g（5G 工参表，spec2.md §3.3）
-- -----------------------------------------------------------------------------
-- 字段数：31（id + 30 业务/时间字段）
-- 重要：nci 字段必须为 bigint unsigned（NCI 为 36bit，最大 68,719,476,735）
CREATE TABLE IF NOT EXISTS `fa_base_station_5g` (
    `id`           bigint unsigned NOT NULL AUTO_INCREMENT COMMENT '主键',
    `user_id`      int unsigned NOT NULL DEFAULT 0 COMMENT '上传用户 ID（0=系统导入的公共数据）',
    `site_code`    varchar(64) NOT NULL DEFAULT '' COMMENT '站址编码',
    `site_name`    varchar(128) NOT NULL DEFAULT '' COMMENT '站址名',
    `cell_name`    varchar(128) NOT NULL DEFAULT '' COMMENT '小区名',
    `carrier`      varchar(16) NOT NULL DEFAULT '' COMMENT '运营商（移动/联通/电信，或 00/01/11 标识）',
    `province`     varchar(32) NOT NULL DEFAULT '' COMMENT '省',
    `city`         varchar(32) NOT NULL DEFAULT '' COMMENT '市',
    `district`     varchar(32) NOT NULL DEFAULT '' COMMENT '区',
    `gnbid`        int unsigned NOT NULL DEFAULT 0 COMMENT 'GNBID（= nci / 4096，便于后台筛选）',
    `cellid`       int unsigned NOT NULL DEFAULT 0 COMMENT 'CELLID（= nci % 4096，便于后台筛选）',
    `nci`          bigint unsigned NOT NULL DEFAULT 0 COMMENT 'NCI = GNBID×4096 + CellID（36bit 全球小区标识，最大 68719476735，必须 bigint unsigned）',
    `band`         varchar(16) NOT NULL DEFAULT '' COMMENT 'BAND（如 n78/n79）',
    `arfcn_ssb`    int NOT NULL DEFAULT 0 COMMENT 'SSB ARFCN',
    `gscn`         int NOT NULL DEFAULT 0 COMMENT 'GSCN',
    `arfcn`        int NOT NULL DEFAULT 0 COMMENT '载波中心 ARFCN',
    `pci`          int NOT NULL DEFAULT 0 COMMENT 'PCI',
    `tac`          int NOT NULL DEFAULT 0 COMMENT 'TAC',
    `network_mode` varchar(8) NOT NULL DEFAULT '' COMMENT '网络模式：SA/NSA',
    `cover_type`   varchar(16) NOT NULL DEFAULT '' COMMENT '覆盖类型',
    `lng`          decimal(10,6) NOT NULL DEFAULT 0.000000 COMMENT '经度',
    `lat`          decimal(10,6) NOT NULL DEFAULT 0.000000 COMMENT '纬度',
    `geom`         point NOT NULL SRID 4326 COMMENT '空间坐标点（用于空间索引，lng/lat 同步更新）',
    `azimuth`      decimal(6,2) NOT NULL DEFAULT 0.00 COMMENT '方位角',
    `mech_tilt`    decimal(6,2) NOT NULL DEFAULT 0.00 COMMENT '机械倾角',
    `elec_tilt`    decimal(6,2) NOT NULL DEFAULT 0.00 COMMENT '电子倾角',
    `ant_height`   decimal(6,2) NOT NULL DEFAULT 0.00 COMMENT '天线挂高',
    `remark`       text NULL COMMENT '备注',
    `status`       enum('normal','hidden') NOT NULL DEFAULT 'normal' COMMENT '状态：normal/hidden',
    `createtime`   int unsigned NOT NULL DEFAULT 0 COMMENT '创建时间戳（秒级）',
    `updatetime`   int unsigned NOT NULL DEFAULT 0 COMMENT '更新时间戳（秒级）',
    PRIMARY KEY (`id`) USING BTREE,
    INDEX `idx_gnbid_cellid` (`gnbid`, `cellid`) USING BTREE COMMENT '后台按 GNBID+CELLID 筛选',
    INDEX `idx_carrier` (`carrier`) USING BTREE COMMENT '按运营商筛选',
    INDEX `idx_region` (`province`, `city`, `district`) USING BTREE COMMENT '按地区筛选',
    INDEX `idx_user_id` (`user_id`) USING BTREE COMMENT '按用户查询自己的工参数据',
    UNIQUE INDEX `uk_nci` (`nci`) USING BTREE COMMENT 'NCI 唯一索引，by_cell 查询主索引',
    SPATIAL INDEX `sp_geom` (`geom`) COMMENT '空间索引，百万级数据下地理范围查询毫秒级返回'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='5G 工参表';


-- -----------------------------------------------------------------------------
-- 4. fa_speed_test_record（测速记录表，spec2.md §3.4）
-- -----------------------------------------------------------------------------
-- 字段数：19（id + 18 业务/时间字段）
-- 字段与 Android SpeedTestRecord Entity 严格对齐
CREATE TABLE IF NOT EXISTS `fa_speed_test_record` (
    `id`               bigint unsigned NOT NULL AUTO_INCREMENT COMMENT '主键（云端主键，与本地 id 不冲突）',
    `user_id`          int unsigned NOT NULL DEFAULT 0 COMMENT '上传用户 ID',
    `local_id`         bigint NULL COMMENT '客户端本地 id（用于回执去重）',
    `test_time`        bigint NOT NULL DEFAULT 0 COMMENT '测试时间戳（毫秒时间戳）',
    `enb_id_or_gnb_id` int NULL COMMENT '占用基站 ENBID 或 GNBID',
    `cell_id`          int NULL COMMENT '占用基站 CELLID',
    `rsrp`             int NULL COMMENT 'RSRP（dBm，负值）',
    `sinr`             float NULL COMMENT 'SINR（dB）',
    `rsrq`             int NULL COMMENT 'RSRQ（dB）',
    `rssi`             int NULL COMMENT 'RSSI（dBm）',
    `ip_address`       varchar(64) NULL COMMENT 'IP 地址',
    `latency`          float NULL COMMENT '延迟（ms）',
    `jitter`           float NULL COMMENT '抖动（ms）',
    `dl_rate`          float NULL COMMENT '下行平均速率（Mbps）',
    `ul_rate`          float NULL COMMENT '上行平均速率（Mbps）',
    `dl_rate_max`      float NULL DEFAULT 0 COMMENT '下行峰值速率（Mbps）',
    `ul_rate_max`      float NULL DEFAULT 0 COMMENT '上行峰值速率（Mbps）',
    `network_type`     varchar(16) NULL COMMENT '网络类型：WiFi / LTE / NR',
    `createtime`       int unsigned NOT NULL DEFAULT 0 COMMENT '上传时间戳（秒级）',
    PRIMARY KEY (`id`) USING BTREE,
    INDEX `idx_user_time` (`user_id`, `test_time`) USING BTREE COMMENT '按用户+时间查询',
    UNIQUE INDEX `idx_user_localid` (`user_id`, `local_id`) USING BTREE COMMENT '同用户同 local_id 去重；冲突时业务端直接返回已有云端 ID'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='测速记录表';


-- -----------------------------------------------------------------------------
-- 5. fa_gps_record（卫星打点记录表，spec2.md §3.5）
-- -----------------------------------------------------------------------------
-- 字段数：10（id + 9 业务/时间字段）
-- 字段与 Android GpsRecord Entity 严格对齐
CREATE TABLE IF NOT EXISTS `fa_gps_record` (
    `id`           bigint unsigned NOT NULL AUTO_INCREMENT COMMENT '主键',
    `user_id`      int unsigned NOT NULL DEFAULT 0 COMMENT '上传用户 ID',
    `local_id`     bigint NULL COMMENT '客户端本地 id',
    `address_name` varchar(255) NOT NULL DEFAULT '' COMMENT '地址名称',
    `record_time`  bigint NOT NULL DEFAULT 0 COMMENT '记录时间戳（毫秒时间戳）',
    `latitude`     decimal(10,7) NOT NULL DEFAULT 0.0000000 COMMENT '纬度（WGS84）',
    `longitude`    decimal(10,7) NOT NULL DEFAULT 0.0000000 COMMENT '经度（WGS84）',
    `altitude`     decimal(10,2) NOT NULL DEFAULT 0.00 COMMENT '海拔（m）',
    `remark`       text NULL COMMENT '备注',
    `createtime`   int unsigned NOT NULL DEFAULT 0 COMMENT '上传时间戳（秒级）',
    PRIMARY KEY (`id`) USING BTREE,
    INDEX `idx_user_time` (`user_id`, `record_time`) USING BTREE COMMENT '按用户+时间查询',
    UNIQUE INDEX `idx_user_localid` (`user_id`, `local_id`) USING BTREE COMMENT '同用户同 local_id 去重'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='卫星打点记录表';


-- -----------------------------------------------------------------------------
-- 6. fa_signal_record（信号采集记录表，spec2.md §3.6，新增）
-- -----------------------------------------------------------------------------
-- 字段数：19（id + 18 业务/时间字段）
-- Android 端每秒采集一条，用于历史回溯与数据可视化。
-- 字段与 SignalRecord Entity 对齐。
-- 注意：此功能默认不开启自动上报，需用户在 App 中手动开启后才会同步数据。
CREATE TABLE IF NOT EXISTS `fa_signal_record` (
    `id`         bigint unsigned NOT NULL AUTO_INCREMENT COMMENT '主键',
    `user_id`    int unsigned NOT NULL DEFAULT 0 COMMENT '上传用户 ID',
    `local_id`   bigint NULL COMMENT '客户端本地 id',
    `timestamp`  bigint NOT NULL DEFAULT 0 COMMENT '采集时间戳（毫秒时间戳）',
    `tac`        int NOT NULL DEFAULT 0 COMMENT 'TAC',
    `pci`        int NOT NULL DEFAULT 0 COMMENT 'PCI',
    `enb_id`     int NULL COMMENT 'ENBID（4G）',
    `gnb_id`     int NULL COMMENT 'GNBID（5G）',
    `cell_id`    int NOT NULL DEFAULT 0 COMMENT 'CELLID',
    `rsrp`       int NOT NULL DEFAULT 0 COMMENT 'RSRP',
    `sinr`       float NOT NULL DEFAULT 0 COMMENT 'SINR',
    `rsrq`       int NOT NULL DEFAULT 0 COMMENT 'RSRQ',
    `rssi`       int NOT NULL DEFAULT 0 COMMENT 'RSSI',
    `band`       varchar(16) NULL COMMENT 'BAND',
    `earfcn`     int NULL COMMENT 'EARFCN（4G）/ SSB ARFCN（5G）',
    `latitude`   decimal(10,7) NULL COMMENT '纬度',
    `longitude`  decimal(10,7) NULL COMMENT '经度',
    `slot`       tinyint NOT NULL DEFAULT 0 COMMENT '来源卡槽（0=卡槽1, 1=卡槽2）',
    `createtime` int unsigned NOT NULL DEFAULT 0 COMMENT '上传时间戳（秒级）',
    PRIMARY KEY (`id`) USING BTREE,
    INDEX `idx_user_time` (`user_id`, `timestamp`) USING BTREE COMMENT '按用户+时间查询',
    INDEX `idx_user_slot` (`user_id`, `slot`) USING BTREE COMMENT '按卡槽筛选',
    UNIQUE INDEX `idx_user_localid` (`user_id`, `local_id`) USING BTREE COMMENT '同用户同 local_id 去重'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='信号采集记录表（默认不上报，需用户手动开启）';


-- -----------------------------------------------------------------------------
-- 7. fa_operation_log（操作日志表，spec2.md §3.7，新增）
-- -----------------------------------------------------------------------------
-- 字段数：10（id + 9 业务/时间字段）
-- 记录用户在前台的关键操作（登录、设备绑定/解绑、基站增删改、记录删除等），
-- 用于审计与问题排查。
CREATE TABLE IF NOT EXISTS `fa_operation_log` (
    `id`          bigint unsigned NOT NULL AUTO_INCREMENT COMMENT '主键',
    `user_id`     int unsigned NOT NULL DEFAULT 0 COMMENT '操作用户 ID',
    `device_id`   varchar(64) NULL COMMENT '操作设备 ID（16 位大写十六进制）',
    `module`      varchar(32) NOT NULL DEFAULT '' COMMENT '模块：user/station_4g/station_5g/speed_test/gps/signal/auth',
    `action`      varchar(32) NOT NULL DEFAULT '' COMMENT '动作：login/logout/bind_device/unbind_device/create/update/delete/import/export',
    `target_id`   bigint unsigned NULL COMMENT '操作目标记录 ID（如基站 ID、记录 ID）',
    `description` varchar(255) NULL COMMENT '操作描述（如 删除基站: SZ0001234）',
    `ip`          varchar(64) NULL COMMENT '客户端 IP',
    `user_agent`  varchar(255) NULL COMMENT '客户端 User-Agent',
    `createtime`  int unsigned NOT NULL DEFAULT 0 COMMENT '操作时间戳（秒级）',
    PRIMARY KEY (`id`) USING BTREE,
    INDEX `idx_user_time` (`user_id`, `createtime`) USING BTREE COMMENT '按用户查询操作历史',
    INDEX `idx_module_action` (`module`, `action`) USING BTREE COMMENT '按模块+动作筛选'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='前台用户操作日志表（审计用）';


-- =============================================================================
-- 附录：数据导入时自动填充 eci / nci / geom 的 UPDATE 语句示例
-- =============================================================================
-- 说明：以下语句仅在数据导入流程中按需调用，不在迁移阶段自动执行。
-- 推荐放在后端 Service 层的 Excel 导入任务中，于批量插入后立即执行。

-- ---- 4G：根据 enbid/cellid 自动计算 ECI（如 Excel 未提供 ECI 列） ----
-- UPDATE `fa_base_station_4g`
--    SET `eci` = `enbid` * 256 + `cellid`
--  WHERE `eci` = 0 OR `eci` IS NULL;

-- ---- 4G：根据 lng/lat 同步生成 geom（SRID 4326） ----
-- UPDATE `fa_base_station_4g`
--    SET `geom` = ST_SRID(POINT(`lng`, `lat`), 4326)
--  WHERE `lng` <> 0 AND `lat` <> 0;

-- ---- 5G：根据 gnbid/cellid 自动计算 NCI（如 Excel 未提供 NCI 列） ----
-- UPDATE `fa_base_station_5g`
--    SET `nci` = `gnbid` * 4096 + `cellid`
--  WHERE `nci` = 0 OR `nci` IS NULL;

-- ---- 5G：根据 lng/lat 同步生成 geom（SRID 4326） ----
-- UPDATE `fa_base_station_5g`
--    SET `geom` = ST_SRID(POINT(`lng`, `lat`), 4326)
--  WHERE `lng` <> 0 AND `lat` <> 0;

-- =============================================================================
-- End of migration.sql
-- =============================================================================
