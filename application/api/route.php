<?php
use think\Route;

// ============================================================
// 网优随心 APP 接口路由（spec2.md 第四节）
// 所有路由前缀 /api，已由 FastAdmin 模块配置自动添加
// 显式注册路由与 FastAdmin 默认约定路由共存，不影响后者
// ============================================================

// ---------- 用户认证（公开接口，加密白名单）----------
Route::post('api/user/login', 'api/user/login');
Route::post('api/user/register', 'api/user/register');
Route::post('api/user/refresh_token', 'api/user/refreshToken');
Route::get('api/common/public_key', 'api/common/publicKey');

// ---------- 用户中心（需登录 + 设备绑定）----------
Route::get('api/user/profile', 'api/user/profile');
Route::post('api/user/profile_update', 'api/user/profileUpdate');
Route::post('api/user/bind_device', 'api/user/bindDevice');
Route::post('api/user/unbind_device', 'api/user/unbindDevice');
Route::get('api/user/vip_status', 'api/user/vipStatus');
Route::post('api/user/change_password', 'api/user/changePassword');
Route::post('api/user/logout', 'api/user/logout');

// ---------- 4G 基站工参 ----------
Route::get('api/base_station_4g/list', 'api/base_station_4g/list');
Route::get('api/base_station_4g/by_cell', 'api/base_station_4g/byCell');
Route::post('api/base_station_4g/create', 'api/base_station_4g/create');
Route::post('api/base_station_4g/update', 'api/base_station_4g/update');
Route::post('api/base_station_4g/delete', 'api/base_station_4g/delete');
Route::get('api/base_station_4g/my_list', 'api/base_station_4g/myList');
Route::post('api/base_station_4g/import', 'api/base_station_4g/import');  // 白名单
Route::get('api/base_station_4g/import_status', 'api/base_station_4g/importStatus');
Route::get('api/base_station_4g/import_result', 'api/base_station_4g/importResult');
Route::post('api/base_station_4g/import_cancel', 'api/base_station_4g/importCancel');
Route::get('api/base_station_4g/export_template', 'api/base_station_4g/exportTemplate');  // 白名单

// ---------- 5G 基站工参 ----------
Route::get('api/base_station_5g/list', 'api/base_station_5g/list');
Route::get('api/base_station_5g/by_cell', 'api/base_station_5g/byCell');
Route::post('api/base_station_5g/create', 'api/base_station_5g/create');
Route::post('api/base_station_5g/update', 'api/base_station_5g/update');
Route::post('api/base_station_5g/delete', 'api/base_station_5g/delete');
Route::get('api/base_station_5g/my_list', 'api/base_station_5g/myList');
Route::post('api/base_station_5g/import', 'api/base_station_5g/import');  // 白名单
Route::get('api/base_station_5g/import_status', 'api/base_station_5g/importStatus');
Route::get('api/base_station_5g/import_result', 'api/base_station_5g/importResult');
Route::post('api/base_station_5g/import_cancel', 'api/base_station_5g/importCancel');
Route::get('api/base_station_5g/export_template', 'api/base_station_5g/exportTemplate');  // 白名单

// ---------- 测速记录同步与管理 ----------
Route::post('api/speed_test_record/batch_upload', 'api/speed_test_record/batchUpload');
Route::get('api/speed_test_record/list', 'api/speed_test_record/list');
Route::get('api/speed_test_record/my_list', 'api/speed_test_record/myList');
Route::get('api/speed_test_record/detail', 'api/speed_test_record/detail');
Route::post('api/speed_test_record/delete', 'api/speed_test_record/delete');
Route::get('api/speed_test_record/export', 'api/speed_test_record/export');

// ---------- 卫星打点记录同步与管理 ----------
Route::post('api/gps_record/batch_upload', 'api/gps_record/batchUpload');
Route::get('api/gps_record/list', 'api/gps_record/list');
Route::get('api/gps_record/my_list', 'api/gps_record/myList');
Route::get('api/gps_record/detail', 'api/gps_record/detail');
Route::post('api/gps_record/update', 'api/gps_record/update');
Route::post('api/gps_record/delete', 'api/gps_record/delete');
Route::get('api/gps_record/export', 'api/gps_record/export');

// ---------- 信号采集记录同步与管理 ----------
Route::post('api/signal_record/batch_upload', 'api/signal_record/batchUpload');
Route::get('api/signal_record/list', 'api/signal_record/list');
Route::get('api/signal_record/my_list', 'api/signal_record/myList');
Route::post('api/signal_record/delete', 'api/signal_record/delete');
Route::post('api/signal_record/clear', 'api/signal_record/clear');
Route::get('api/signal_record/export', 'api/signal_record/export');

// ---------- 操作日志 ----------
Route::get('api/operation_log/my_list', 'api/operation_log/myList');
Route::get('api/operation_log/detail', 'api/operation_log/detail');
