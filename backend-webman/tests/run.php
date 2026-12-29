<?php
/**
 * 测试入口：php tests/run.php
 * 逐个加载 tests/*_test.php（每个测试文件自己 require bootstrap.php），
 * 全部跑完后由 bootstrap 的 shutdown 函数打印汇总并设置退出码。
 */
$files = glob(__DIR__ . '/*_test.php') ?: [];
sort($files);

foreach ($files as $file) {
    require $file;
}
