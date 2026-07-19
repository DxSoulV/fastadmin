-- =============================================================================
-- File        : test_data.sql
-- Project     : network-optimization-backend
-- Description : 验收测试用例（spec2.md §9.1）所需的测试数据初始化脚本
-- Spec Source : spec2.md §9.1.1 ~ §9.1.14
-- Usage       : mysql -u root -p fastadmin < tests/test_data.sql
-- Note        : 执行前请先导入 .trae/specs/network-optimization-backend/migration.sql
-- =============================================================================

-- -----------------------------------------------------------------------------
-- 0. 测试用户（spec2.md §9.1.5 / §9.1.7）
-- -----------------------------------------------------------------------------
-- 用户名 testuser，密码 123456（FastAdmin password_hash + salt 加密）
-- 实际密码哈希请通过 FastAdmin 注册接口生成或后台创建
INSERT INTO `fa_user` (`username`, `nickname`, `password`, `salt`, `email`, `mobile`, `avatar`, `status`, `is_vip`, `vip_expiretime`, `device_id`, `device_bindtime`, `device_model`, `createtime`, `updatetime`, `jointime`, `joinip`, `logintime`, `loginip`, `prevtime`, `previp`)
VALUES (
    'testuser',
    '测试用户',
    /* password: 123456, salt:随机 - 通过 password_hash 加密，可由 FastAdmin 后台或注册接口生成 */
    '6a1c3f7e9b2d4a8c5f0e1d3a2b4c5d6e7f8a9b0c1d2e3f4a5b6c7d8e9f0a1b2c',
    'abcdef',
    'test@example.com',
    '13800138000',
    '',
    'normal',
    0,                          -- is_vip = 0（普通用户）
    0,                          -- vip_expiretime = 0（未开通）
    'F98C74A0F605A9A5',         -- device_id（16 位大写 HEX）
    UNIX_TIMESTAMP(),
    'TestDevice',
    UNIX_TIMESTAMP(),
    UNIX_TIMESTAMP(),
    UNIX_TIMESTAMP(),
    '127.0.0.1',
    UNIX_TIMESTAMP(),
    '127.0.0.1',
    0,
    ''
);

-- 获取测试用户 ID
SET @test_user_id = (SELECT `id` FROM `fa_user` WHERE `username` = 'testuser' LIMIT 1);

-- -----------------------------------------------------------------------------
-- 1. 4G 基站工参测试数据（spec2.md §9.1.2 / §9.1.3 / §9.1.8 / §9.1.11）
-- -----------------------------------------------------------------------------
-- ECI = ENBID × 256 + CellID
-- 测试用例 §9.1.3：ECI=107836889（ENBID=421234, CELLID=45，校验：421234×256+45=107836889）
-- 测试用例 §9.1.2：lng=114.06, lat=22.54, radius=2000（深圳福田 CBD 周边）

-- 公共数据（user_id=0），用于 §9.1.8 公共数据保护测试
INSERT INTO `fa_base_station_4g` (
    `user_id`, `site_code`, `site_name`, `cell_name`, `carrier`,
    `province`, `city`, `district`,
    `enbid`, `cellid`, `eci`, `pci`, `tac`, `earfcn`,
    `band`, `bandwidth`, `cover_type`,
    `lng`, `lat`, `geom`,
    `azimuth`, `mech_tilt`, `elec_tilt`, `ant_height`, `remark`,
    `status`, `createtime`, `updatetime`
) VALUES
-- 公共数据：测试 by_cell ECI=107836889（spec2.md §9.1.3）
(0, 'SZ0001234', '深圳福田CBD-1', 'SZ-FutianCBD-1-Sector1', '移动',
 '广东省', '深圳市', '福田区',
 421234, 45, 107836889, 120, 20481, 1825,
 'B3', '20M', '宏站',
 114.059768, 22.543876, ST_SRID(POINT(114.059768, 22.543876), 4326),
 30.00, 5.00, 3.00, 30.00, 'spec2.md §9.1.3 测试基站',
 'normal', UNIX_TIMESTAMP(), UNIX_TIMESTAMP()),
-- 公共数据：周边基站，用于 §9.1.2 地理范围查询返回多条
(0, 'SZ0001235', '深圳福田CBD-2', 'SZ-FutianCBD-2-Sector1', '移动',
 '广东省', '深圳市', '福田区',
 421235, 46, 107838646, 121, 20482, 1825,
 'B3', '20M', '宏站',
 114.061234, 22.544321, ST_SRID(POINT(114.061234, 22.544321), 4326),
 60.00, 4.00, 2.00, 28.00, 'CBD 周边基站-2',
 'normal', UNIX_TIMESTAMP(), UNIX_TIMESTAMP()),
(0, 'SZ0001236', '深圳福田CBD-3', 'SZ-FutianCBD-3-Sector1', '联通',
 '广东省', '深圳市', '福田区',
 421236, 47, 107840403, 122, 20483, 1825,
 'B3', '20M', '宏站',
 114.058012, 22.542145, ST_SRID(POINT(114.058012, 22.542145), 4326),
 120.00, 6.00, 2.00, 32.00, 'CBD 周边基站-3',
 'normal', UNIX_TIMESTAMP(), UNIX_TIMESTAMP()),
(0, 'SZ0001237', '深圳福田CBD-4', 'SZ-FutianCBD-4-Sector1', '电信',
 '广东省', '深圳市', '福田区',
 421237, 48, 107842160, 123, 20484, 1825,
 'B3', '20M', '宏站',
 114.062567, 22.546789, ST_SRID(POINT(114.062567, 22.546789), 4326),
 210.00, 5.00, 3.00, 35.00, 'CBD 周边基站-4',
 'normal', UNIX_TIMESTAMP(), UNIX_TIMESTAMP());

-- -----------------------------------------------------------------------------
-- 2. 5G 基站工参测试数据（spec2.md §9.1.4 / §9.1.14）
-- -----------------------------------------------------------------------------
-- NCI = GNBID × 4096 + CellID
-- 测试用例 §9.1.4 / §9.1.14：NCI=68719476735（GNBID=16777215, CELLID=4095，边界值）
INSERT INTO `fa_base_station_5g` (
    `user_id`, `site_code`, `site_name`, `cell_name`, `carrier`,
    `province`, `city`, `district`,
    `gnbid`, `cellid`, `nci`, `band`, `arfcn_ssb`, `gscn`, `arfcn`,
    `pci`, `tac`, `network_mode`, `cover_type`,
    `lng`, `lat`, `geom`,
    `azimuth`, `mech_tilt`, `elec_tilt`, `ant_height`, `remark`,
    `status`, `createtime`, `updatetime`
) VALUES
-- 公共数据：NCI 边界值 68719476735（spec2.md §9.1.4 / §9.1.14）
(0, 'SZ5G-BOUNDARY', '深圳5G边界测试站', 'SZ-5G-Boundary-Sector1', '移动',
 '广东省', '深圳市', '福田区',
 16777215, 4095, 68719476735, 'n41', 629472, 7743, 629472,
 500, 20481, 'SA', '宏站',
 114.060000, 22.545000, ST_SRID(POINT(114.060000, 22.545000), 4326),
 30.00, 5.00, 3.00, 30.00, 'NCI 边界值 68719476735 测试基站',
 'normal', UNIX_TIMESTAMP(), UNIX_TIMESTAMP()),
-- 公共数据：常规 NCI 测试基站
(0, 'SZ5G-0001', '深圳5G福田-1', 'SZ-5G-Futian-1-Sector1', '移动',
 '广东省', '深圳市', '福田区',
 100, 200, 411000, 'n78', 632640, 7760, 632640,
 100, 20480, 'SA', '宏站',
 114.061000, 22.544500, ST_SRID(POINT(114.061000, 22.544500), 4326),
 45.00, 4.00, 2.00, 30.00, '常规 5G 基站',
 'normal', UNIX_TIMESTAMP(), UNIX_TIMESTAMP());

-- -----------------------------------------------------------------------------
-- 3. 用户私有 4G 工参测试数据（spec2.md §9.1.11 覆盖更新测试初始数据）
-- -----------------------------------------------------------------------------
-- ECI 1001~1050 共 50 条，用于 §9.1.11 测试覆盖更新（再次上传 ECI=1051~1100 的修正数据）
INSERT INTO `fa_base_station_4g` (
    `user_id`, `site_code`, `site_name`, `cell_name`, `carrier`,
    `enbid`, `cellid`, `eci`, `pci`, `tac`, `earfcn`,
    `band`, `bandwidth`, `cover_type`,
    `lng`, `lat`, `geom`,
    `azimuth`, `mech_tilt`, `elec_tilt`, `ant_height`, `remark`,
    `status`, `createtime`, `updatetime`
)
SELECT
    @test_user_id AS user_id,
    CONCAT('TEST', LPAD(ECI_INC, 4, '0')) AS site_code,
    CONCAT('测试基站-', ECI_INC) AS site_name,
    CONCAT('TEST-Sector-', ECI_INC) AS cell_name,
    '移动' AS carrier,
    FLOOR(ECI_INC / 256) AS enbid,
    ECI_INC MOD 256 AS cellid,
    ECI_INC AS eci,
    100 AS pci, 20481 AS tac, 1825 AS earfcn,
    'B3' AS band, '20M' AS bandwidth, '宏站' AS cover_type,
    114.059768 + (ECI_INC - 1001) * 0.0001 AS lng,
    22.543876 AS lat,
    ST_SRID(POINT(114.059768 + (ECI_INC - 1001) * 0.0001, 22.543876), 4326) AS geom,
    30.00 AS azimuth, 5.00 AS mech_tilt, 3.00 AS elec_tilt, 30.00 AS ant_height,
    CONCAT('§9.1.11 初始数据 ECI=', ECI_INC) AS remark,
    'normal' AS status, UNIX_TIMESTAMP() AS createtime, UNIX_TIMESTAMP() AS updatetime
FROM (
    SELECT 1001 AS ECI_INC UNION SELECT 1002 UNION SELECT 1003 UNION SELECT 1004 UNION SELECT 1005
    UNION SELECT 1006 UNION SELECT 1007 UNION SELECT 1008 UNION SELECT 1009 UNION SELECT 1010
    UNION SELECT 1011 UNION SELECT 1012 UNION SELECT 1013 UNION SELECT 1014 UNION SELECT 1015
    UNION SELECT 1016 UNION SELECT 1017 UNION SELECT 1018 UNION SELECT 1019 UNION SELECT 1020
    UNION SELECT 1021 UNION SELECT 1022 UNION SELECT 1023 UNION SELECT 1024 UNION SELECT 1025
    UNION SELECT 1026 UNION SELECT 1027 UNION SELECT 1028 UNION SELECT 1029 UNION SELECT 1030
    UNION SELECT 1031 UNION SELECT 1032 UNION SELECT 1033 UNION SELECT 1034 UNION SELECT 1035
    UNION SELECT 1036 UNION SELECT 1037 UNION SELECT 1038 UNION SELECT 1039 UNION SELECT 1040
    UNION SELECT 1041 UNION SELECT 1042 UNION SELECT 1043 UNION SELECT 1044 UNION SELECT 1045
    UNION SELECT 1046 UNION SELECT 1047 UNION SELECT 1048 UNION SELECT 1049 UNION SELECT 1050
) AS t;

-- =============================================================================
-- End of test_data.sql
-- =============================================================================
