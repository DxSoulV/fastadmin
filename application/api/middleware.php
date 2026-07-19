<?php
// API 模块中间件注册
// 顺序很重要：SnakeToCamel → Encryption → Token → DeviceCheck
// 详见 spec2.md 8.1.5 / 8.2.7（DeviceCheck 注册）章节
//
// ------------------------------------------------------------
// 中间件分组逻辑（spec2.md 第四节 + Task 17）
// ------------------------------------------------------------
// 【公开组】无需登录、免加密的接口：
//   - api/user/login
//   - api/user/register
//   - api/user/refresh_token
//   - api/common/public_key
//   - api/base_station_4g/import
//   - api/base_station_5g/import
//   - api/base_station_4g/export_template
//   - api/base_station_5g/export_template
//   实现方式：
//     1) 控制器 $noNeedLogin 数组声明免登录方法
//        （User.php：login/register/refreshToken；Common.php：publicKey；
//         BaseStation4g/5g.php：exportTemplate）
//     2) application/extra/encryption.php 的 whitelist 数组声明加密豁免
//        （import/export_template 因大文件/二进制流不走加解密）
//   注意：import 接口虽免加密，但仍需登录（TokenMiddleware 校验）。
//
// 【鉴权组】需登录 + 设备绑定的接口：
//   除上述公开组外的所有接口（profile/profile_update/bind_device/
//   unbind_device/vip_status/change_password/logout/by_cell/create/
//   update/delete/my_list/list/detail/batch_upload/clear/export/
//   import_status/import_result/import_cancel/operation_log 等）
//   强制经过：
//     - EncryptionMiddleware：请求/响应 RSA+AES 加密
//     - TokenMiddleware：校验 access_token（JWT）
//     - DeviceCheckMiddleware：校验设备 ID 与账号绑定一致性
// ------------------------------------------------------------
return [
    \app\api\middleware\SnakeToCamel::class,
    \app\api\middleware\EncryptionMiddleware::class,
    \app\api\middleware\TokenMiddleware::class,
    \app\api\middleware\DeviceCheckMiddleware::class,
];
