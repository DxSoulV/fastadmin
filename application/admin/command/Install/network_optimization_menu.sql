-- =============================================================================
-- File        : network_optimization_menu.sql
-- Project     : network-optimization-backend
-- Description : 网优随心后台菜单初始化（向 fa_auth_rule 表插入菜单项）
-- Spec Source : spec2.md §6 后台菜单设计
-- Tables      : fa_auth_rule
-- Usage       : mysql -u<user> -p<password> <db_name> < network_optimization_menu.sql
-- Note        : 本脚本可重复执行（idempotent），首次执行前会清理已存在的网优菜单
-- =============================================================================

-- -----------------------------------------------------------------------------
-- 清理已存在的网优菜单（保证可重复执行）
-- -----------------------------------------------------------------------------
DELETE FROM `fa_auth_rule`
 WHERE `name` IN (
    'network',
    'basestation4g', 'basestation4g/index', 'basestation4g/add', 'basestation4g/edit',
    'basestation4g/del', 'basestation4g/multi', 'basestation4g/import', 'basestation4g/recyclebin',
    'basestation5g', 'basestation5g/index', 'basestation5g/add', 'basestation5g/edit',
    'basestation5g/del', 'basestation5g/multi', 'basestation5g/import', 'basestation5g/recyclebin',
    'speedtestrecord', 'speedtestrecord/index', 'speedtestrecord/add', 'speedtestrecord/edit',
    'speedtestrecord/del', 'speedtestrecord/multi', 'speedtestrecord/import', 'speedtestrecord/recyclebin',
    'gpsrecord', 'gpsrecord/index', 'gpsrecord/add', 'gpsrecord/edit',
    'gpsrecord/del', 'gpsrecord/multi', 'gpsrecord/import', 'gpsrecord/recyclebin',
    'signalrecord', 'signalrecord/index', 'signalrecord/add', 'signalrecord/edit',
    'signalrecord/del', 'signalrecord/multi', 'signalrecord/import', 'signalrecord/recyclebin',
    'operationlog', 'operationlog/index', 'operationlog/add', 'operationlog/edit',
    'operationlog/del', 'operationlog/multi', 'operationlog/import', 'operationlog/recyclebin'
 );

-- -----------------------------------------------------------------------------
-- 一级菜单：网优管理
-- -----------------------------------------------------------------------------
INSERT INTO `fa_auth_rule`
    (`type`, `pid`, `name`, `title`, `icon`, `condition`, `remark`, `ismenu`, `createtime`, `updatetime`, `weigh`, `status`)
VALUES
    ('file', 0, 'network', '网优管理', 'fa fa-map-marker', '', '网优随心功能管理', 1, UNIX_TIMESTAMP(), UNIX_TIMESTAMP(), 50, 'normal');

-- 假设上面插入的菜单 ID 为 @network_pid，子菜单使用子查询获取
SET @network_pid = (SELECT `id` FROM `fa_auth_rule` WHERE `name` = 'network' LIMIT 1);

-- -----------------------------------------------------------------------------
-- 二级菜单（6 个 CRUD 模块）
-- -----------------------------------------------------------------------------
INSERT INTO `fa_auth_rule`
    (`type`, `pid`, `name`, `title`, `icon`, `condition`, `remark`, `ismenu`, `createtime`, `updatetime`, `weigh`, `status`)
VALUES
    ('file', @network_pid, 'basestation4g',  '4G基站工参', 'fa fa-broadcast-tower', '', '4G 基站工参管理', 1, UNIX_TIMESTAMP(), UNIX_TIMESTAMP(), 60, 'normal'),
    ('file', @network_pid, 'basestation5g',  '5G基站工参', 'fa fa-wifi',           '', '5G 基站工参管理', 1, UNIX_TIMESTAMP(), UNIX_TIMESTAMP(), 50, 'normal'),
    ('file', @network_pid, 'speedtestrecord', '测速记录',   'fa fa-tachometer',     '', '用户测速记录管理', 1, UNIX_TIMESTAMP(), UNIX_TIMESTAMP(), 40, 'normal'),
    ('file', @network_pid, 'gpsrecord',       '卫星打点',   'fa fa-map-pin',        '', '卫星打点记录管理', 1, UNIX_TIMESTAMP(), UNIX_TIMESTAMP(), 30, 'normal'),
    ('file', @network_pid, 'signalrecord',    '信号采集',   'fa fa-signal',         '', '信号采集记录管理', 1, UNIX_TIMESTAMP(), UNIX_TIMESTAMP(), 20, 'normal'),
    ('file', @network_pid, 'operationlog',    '操作日志',   'fa fa-history',        '', '前台用户操作日志', 1, UNIX_TIMESTAMP(), UNIX_TIMESTAMP(), 10, 'normal');

-- -----------------------------------------------------------------------------
-- 三级菜单（每个 CRUD 控制器的标准 7 个 action：index/add/edit/del/multi/import/recyclebin）
-- -----------------------------------------------------------------------------

-- 4G 基站工参
SET @bs4g_pid = (SELECT `id` FROM `fa_auth_rule` WHERE `name` = 'basestation4g' LIMIT 1);
INSERT INTO `fa_auth_rule`
    (`type`, `pid`, `name`, `title`, `icon`, `ismenu`, `createtime`, `updatetime`, `status`)
VALUES
    ('file', @bs4g_pid, 'basestation4g/index',      '查看',   'fa fa-circle-o', 0, UNIX_TIMESTAMP(), UNIX_TIMESTAMP(), 'normal'),
    ('file', @bs4g_pid, 'basestation4g/add',        '添加',   'fa fa-circle-o', 0, UNIX_TIMESTAMP(), UNIX_TIMESTAMP(), 'normal'),
    ('file', @bs4g_pid, 'basestation4g/edit',       '修改',   'fa fa-circle-o', 0, UNIX_TIMESTAMP(), UNIX_TIMESTAMP(), 'normal'),
    ('file', @bs4g_pid, 'basestation4g/del',        '删除',   'fa fa-circle-o', 0, UNIX_TIMESTAMP(), UNIX_TIMESTAMP(), 'normal'),
    ('file', @bs4g_pid, 'basestation4g/multi',      '批量更新', 'fa fa-circle-o', 0, UNIX_TIMESTAMP(), UNIX_TIMESTAMP(), 'normal'),
    ('file', @bs4g_pid, 'basestation4g/import',      '导入',   'fa fa-circle-o', 0, UNIX_TIMESTAMP(), UNIX_TIMESTAMP(), 'normal'),
    ('file', @bs4g_pid, 'basestation4g/recyclebin', '回收站', 'fa fa-circle-o', 0, UNIX_TIMESTAMP(), UNIX_TIMESTAMP(), 'normal');

-- 5G 基站工参
SET @bs5g_pid = (SELECT `id` FROM `fa_auth_rule` WHERE `name` = 'basestation5g' LIMIT 1);
INSERT INTO `fa_auth_rule`
    (`type`, `pid`, `name`, `title`, `icon`, `ismenu`, `createtime`, `updatetime`, `status`)
VALUES
    ('file', @bs5g_pid, 'basestation5g/index',      '查看',   'fa fa-circle-o', 0, UNIX_TIMESTAMP(), UNIX_TIMESTAMP(), 'normal'),
    ('file', @bs5g_pid, 'basestation5g/add',        '添加',   'fa fa-circle-o', 0, UNIX_TIMESTAMP(), UNIX_TIMESTAMP(), 'normal'),
    ('file', @bs5g_pid, 'basestation5g/edit',       '修改',   'fa fa-circle-o', 0, UNIX_TIMESTAMP(), UNIX_TIMESTAMP(), 'normal'),
    ('file', @bs5g_pid, 'basestation5g/del',        '删除',   'fa fa-circle-o', 0, UNIX_TIMESTAMP(), UNIX_TIMESTAMP(), 'normal'),
    ('file', @bs5g_pid, 'basestation5g/multi',      '批量更新', 'fa fa-circle-o', 0, UNIX_TIMESTAMP(), UNIX_TIMESTAMP(), 'normal'),
    ('file', @bs5g_pid, 'basestation5g/import',      '导入',   'fa fa-circle-o', 0, UNIX_TIMESTAMP(), UNIX_TIMESTAMP(), 'normal'),
    ('file', @bs5g_pid, 'basestation5g/recyclebin', '回收站', 'fa fa-circle-o', 0, UNIX_TIMESTAMP(), UNIX_TIMESTAMP(), 'normal');

-- 测速记录
SET @speed_pid = (SELECT `id` FROM `fa_auth_rule` WHERE `name` = 'speedtestrecord' LIMIT 1);
INSERT INTO `fa_auth_rule`
    (`type`, `pid`, `name`, `title`, `icon`, `ismenu`, `createtime`, `updatetime`, `status`)
VALUES
    ('file', @speed_pid, 'speedtestrecord/index',      '查看',   'fa fa-circle-o', 0, UNIX_TIMESTAMP(), UNIX_TIMESTAMP(), 'normal'),
    ('file', @speed_pid, 'speedtestrecord/add',        '添加',   'fa fa-circle-o', 0, UNIX_TIMESTAMP(), UNIX_TIMESTAMP(), 'normal'),
    ('file', @speed_pid, 'speedtestrecord/edit',       '修改',   'fa fa-circle-o', 0, UNIX_TIMESTAMP(), UNIX_TIMESTAMP(), 'normal'),
    ('file', @speed_pid, 'speedtestrecord/del',        '删除',   'fa fa-circle-o', 0, UNIX_TIMESTAMP(), UNIX_TIMESTAMP(), 'normal'),
    ('file', @speed_pid, 'speedtestrecord/multi',      '批量更新', 'fa fa-circle-o', 0, UNIX_TIMESTAMP(), UNIX_TIMESTAMP(), 'normal'),
    ('file', @speed_pid, 'speedtestrecord/import',      '导入',   'fa fa-circle-o', 0, UNIX_TIMESTAMP(), UNIX_TIMESTAMP(), 'normal'),
    ('file', @speed_pid, 'speedtestrecord/recyclebin', '回收站', 'fa fa-circle-o', 0, UNIX_TIMESTAMP(), UNIX_TIMESTAMP(), 'normal');

-- 卫星打点
SET @gps_pid = (SELECT `id` FROM `fa_auth_rule` WHERE `name` = 'gpsrecord' LIMIT 1);
INSERT INTO `fa_auth_rule`
    (`type`, `pid`, `name`, `title`, `icon`, `ismenu`, `createtime`, `updatetime`, `status`)
VALUES
    ('file', @gps_pid, 'gpsrecord/index',      '查看',   'fa fa-circle-o', 0, UNIX_TIMESTAMP(), UNIX_TIMESTAMP(), 'normal'),
    ('file', @gps_pid, 'gpsrecord/add',        '添加',   'fa fa-circle-o', 0, UNIX_TIMESTAMP(), UNIX_TIMESTAMP(), 'normal'),
    ('file', @gps_pid, 'gpsrecord/edit',       '修改',   'fa fa-circle-o', 0, UNIX_TIMESTAMP(), UNIX_TIMESTAMP(), 'normal'),
    ('file', @gps_pid, 'gpsrecord/del',        '删除',   'fa fa-circle-o', 0, UNIX_TIMESTAMP(), UNIX_TIMESTAMP(), 'normal'),
    ('file', @gps_pid, 'gpsrecord/multi',      '批量更新', 'fa fa-circle-o', 0, UNIX_TIMESTAMP(), UNIX_TIMESTAMP(), 'normal'),
    ('file', @gps_pid, 'gpsrecord/import',      '导入',   'fa fa-circle-o', 0, UNIX_TIMESTAMP(), UNIX_TIMESTAMP(), 'normal'),
    ('file', @gps_pid, 'gpsrecord/recyclebin', '回收站', 'fa fa-circle-o', 0, UNIX_TIMESTAMP(), UNIX_TIMESTAMP(), 'normal');

-- 信号采集
SET @signal_pid = (SELECT `id` FROM `fa_auth_rule` WHERE `name` = 'signalrecord' LIMIT 1);
INSERT INTO `fa_auth_rule`
    (`type`, `pid`, `name`, `title`, `icon`, `ismenu`, `createtime`, `updatetime`, `status`)
VALUES
    ('file', @signal_pid, 'signalrecord/index',      '查看',   'fa fa-circle-o', 0, UNIX_TIMESTAMP(), UNIX_TIMESTAMP(), 'normal'),
    ('file', @signal_pid, 'signalrecord/add',        '添加',   'fa fa-circle-o', 0, UNIX_TIMESTAMP(), UNIX_TIMESTAMP(), 'normal'),
    ('file', @signal_pid, 'signalrecord/edit',       '修改',   'fa fa-circle-o', 0, UNIX_TIMESTAMP(), UNIX_TIMESTAMP(), 'normal'),
    ('file', @signal_pid, 'signalrecord/del',        '删除',   'fa fa-circle-o', 0, UNIX_TIMESTAMP(), UNIX_TIMESTAMP(), 'normal'),
    ('file', @signal_pid, 'signalrecord/multi',      '批量更新', 'fa fa-circle-o', 0, UNIX_TIMESTAMP(), UNIX_TIMESTAMP(), 'normal'),
    ('file', @signal_pid, 'signalrecord/import',      '导入',   'fa fa-circle-o', 0, UNIX_TIMESTAMP(), UNIX_TIMESTAMP(), 'normal'),
    ('file', @signal_pid, 'signalrecord/recyclebin', '回收站', 'fa fa-circle-o', 0, UNIX_TIMESTAMP(), UNIX_TIMESTAMP(), 'normal');

-- 操作日志
SET @oplog_pid = (SELECT `id` FROM `fa_auth_rule` WHERE `name` = 'operationlog' LIMIT 1);
INSERT INTO `fa_auth_rule`
    (`type`, `pid`, `name`, `title`, `icon`, `ismenu`, `createtime`, `updatetime`, `status`)
VALUES
    ('file', @oplog_pid, 'operationlog/index',      '查看',   'fa fa-circle-o', 0, UNIX_TIMESTAMP(), UNIX_TIMESTAMP(), 'normal'),
    ('file', @oplog_pid, 'operationlog/add',        '添加',   'fa fa-circle-o', 0, UNIX_TIMESTAMP(), UNIX_TIMESTAMP(), 'normal'),
    ('file', @oplog_pid, 'operationlog/edit',       '修改',   'fa fa-circle-o', 0, UNIX_TIMESTAMP(), UNIX_TIMESTAMP(), 'normal'),
    ('file', @oplog_pid, 'operationlog/del',        '删除',   'fa fa-circle-o', 0, UNIX_TIMESTAMP(), UNIX_TIMESTAMP(), 'normal'),
    ('file', @oplog_pid, 'operationlog/multi',      '批量更新', 'fa fa-circle-o', 0, UNIX_TIMESTAMP(), UNIX_TIMESTAMP(), 'normal'),
    ('file', @oplog_pid, 'operationlog/import',      '导入',   'fa fa-circle-o', 0, UNIX_TIMESTAMP(), UNIX_TIMESTAMP(), 'normal'),
    ('file', @oplog_pid, 'operationlog/recyclebin', '回收站', 'fa fa-circle-o', 0, UNIX_TIMESTAMP(), UNIX_TIMESTAMP(), 'normal');

-- =============================================================================
-- End of network_optimization_menu.sql
-- =============================================================================
