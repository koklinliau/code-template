<?php
/**
 * 测试入口：php tests/run.php
 * 逐个加载 tests/*_test.php（每个测试文件自己 require bootstrap.php），
 * 全部跑完后由 bootstrap 的 shutdown 函数打印汇总并设置退出码。
 */

// 未加载 pdo_sqlite 时，先探测当前 PHP 能否用 -d extension=pdo_sqlite 启用：
// 可用则静默重跑自身并透传退出码；不可用则继续往下走（bootstrap 会 fail fast）。
if (!extension_loaded('pdo_sqlite') && getenv('TEMPLATE_TESTS_REEXEC') === false) {
    $probe = escapeshellarg(PHP_BINARY)
        . ' -d extension=pdo_sqlite -r '
        . escapeshellarg("exit(extension_loaded('pdo_sqlite') ? 0 : 1);");
    $probeOut = [];
    $probeCode = 0;
    exec($probe . ' 2>&1', $probeOut, $probeCode);
    if ($probeCode === 0) {
        putenv('TEMPLATE_TESTS_REEXEC=1');
        $cmd = escapeshellarg(PHP_BINARY)
            . ' -d extension=pdo_sqlite '
            . escapeshellarg(__FILE__);
        passthru($cmd, $rc);
        exit($rc);
    }
}

$files = glob(__DIR__ . '/*_test.php') ?: [];
sort($files);

foreach ($files as $file) {
    require $file;
}
