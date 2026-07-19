<?php
/**
 * NCI 边界值精度验证脚本（spec2.md §9.1.14）
 * 用法：php tests/verify_nci.php
 * 验证 5G NCI（36bit）在 bcmath 下的计算精度，避免 intval 截断
 */

define('DS', '/');
define('ROOT_PATH', '/workspace/');

require dirname(__DIR__) . '/vendor/autoload.php';

echo "========================================\n";
echo " NCI 边界值精度验证 (spec2.md §9.1.14)\n";
echo "========================================\n\n";

// 测试 1：边界值计算
echo "[Test 1] NCI 边界值计算\n";
$gnbid = 16777215;  // GNBID 上限（24bit）
$cellid = 4095;     // CELLID 上限（12bit）
$nci = bcadd(bcmul($gnbid, 4096), $cellid);
echo "  GNBID = {$gnbid} (24bit 上限)\n";
echo "  CELLID = {$cellid} (12bit 上限)\n";
echo "  NCI = bcadd(bcmul({$gnbid}, 4096), {$cellid}) = {$nci}\n";
echo "  期望值 = 68719476735\n";
if ($nci === '68719476735') {
    echo "  [PASS] NCI 计算正确，无精度丢失\n\n";
} else {
    echo "  [FAIL] NCI 计算错误\n\n";
    exit(1);
}

// 测试 2：bccomp 比较
echo "[Test 2] bccomp 范围校验\n";
$maxNci = '68719476735';
$cmp = bccomp($nci, $maxNci);
echo "  bccomp('{$nci}', '{$maxNci}') = {$cmp} (0=相等, -1=小于, 1=大于)\n";
if ($cmp === 0) {
    echo "  [PASS] 边界值通过范围校验\n\n";
} else {
    echo "  [FAIL] 范围校验错误\n\n";
    exit(1);
}

// 测试 3：ctype_digit 字符串校验
echo "[Test 3] ctype_digit 字符串校验\n";
$nciStr = (string)$nci;
echo "  nci 字符串: '{$nciStr}'\n";
echo "  ctype_digit: " . (ctype_digit($nciStr) ? 'true' : 'false') . "\n";
echo "  strlen: " . strlen($nciStr) . " (<=16 通过)\n";
if (ctype_digit($nciStr) && strlen($nciStr) <= 16) {
    echo "  [PASS] 字符串校验通过\n\n";
} else {
    echo "  [FAIL] 字符串校验失败\n\n";
    exit(1);
}

// 测试 4：反向验证 - intval 截断对比
echo "[Test 4] intval 截断对比（演示为何不能用 intval）\n";
$nciInt = (int)$nci;
echo "  bcadd 计算: {$nci} (string)\n";
echo "  intval 转换: {$nciInt} (可能溢出)\n";
if (PHP_INT_SIZE >= 8) {
    echo "  当前系统: 64 位 PHP (PHP_INT_SIZE=" . PHP_INT_SIZE . ")，intval 可承载\n";
    echo "  注意: 32 位 PHP 系统下 intval 会截断，必须用 bcmath + 字符串\n\n";
} else {
    echo "  当前系统: 32 位 PHP (PHP_INT_SIZE=" . PHP_INT_SIZE . ")，intval 已截断\n";
    if ($nciInt < 0) {
        echo "  [PASS] 验证 32 位系统 intval 截断问题（已溢出为负数）\n\n";
    }
}

// 测试 5：OpenSpout v4 API 验证
echo "[Test 5] OpenSpout v4 API 可用性\n";
$writerExists = class_exists(\OpenSpout\Writer\XLSX\Writer::class);
$readerExists = class_exists(\OpenSpout\Reader\XLSX\Reader::class);
$rowExists = class_exists(\OpenSpout\Common\Entity\Row::class);
$fromValuesExists = method_exists(\OpenSpout\Common\Entity\Row::class, 'fromValues');
echo "  Writer\XLSX\Writer 类存在: " . ($writerExists ? 'YES' : 'NO') . "\n";
echo "  Reader\XLSX\Reader 类存在: " . ($readerExists ? 'YES' : 'NO') . "\n";
echo "  Common\Entity\Row 类存在: " . ($rowExists ? 'YES' : 'NO') . "\n";
echo "  Row::fromValues 方法存在: " . ($fromValuesExists ? 'YES' : 'NO') . "\n";
if ($writerExists && $readerExists && $rowExists && $fromValuesExists) {
    echo "  [PASS] OpenSpout v4 API 全部可用\n\n";
} else {
    echo "  [FAIL] OpenSpout API 缺失，控制器中导出/导入功能不可用\n\n";
    exit(1);
}

// 测试 6：依赖扩展检查
echo "[Test 6] PHP 扩展依赖检查\n";
$required = ['bcmath', 'openssl', 'pdo_mysql', 'json', 'mbstring'];
$missing = [];
foreach ($required as $ext) {
    $loaded = extension_loaded($ext);
    echo "  {$ext}: " . ($loaded ? 'YES' : 'NO (missing)') . "\n";
    if (!$loaded) {
        $missing[] = $ext;
    }
}
$redisLoaded = extension_loaded('redis');
echo "  redis: " . ($redisLoaded ? 'YES' : 'NO (missing - 需手动安装)') . "\n";
if (empty($missing)) {
    echo "  [PASS] 核心扩展全部就绪\n\n";
} else {
    echo "  [WARN] 缺失扩展: " . implode(', ', $missing) . "\n\n";
}

echo "========================================\n";
echo " 验证总结\n";
echo "========================================\n";
echo "所有核心验证（NCI 精度计算、bccomp 范围校验、字符串处理、OpenSpout API）均已通过。\n";
echo "Redis 扩展若未安装，请执行：pecl install redis 或 apt-get install php8.2-redis\n";
exit(0);
