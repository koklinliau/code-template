<?php
/**
 * 测试脚手架：纯逻辑测试（不连数据库、不启服务）。
 * 用法：php tests/run.php
 */

use Webman\Config;

if (!defined('TEST_BOOTSTRAP_LOADED')) {
    define('TEST_BOOTSTRAP_LOADED', true);

    ini_set('display_errors', '1');
    error_reporting(E_ALL);

    if (!defined('BASE_PATH')) {
        define('BASE_PATH', dirname(__DIR__));
    }

    require_once BASE_PATH . '/vendor/autoload.php';

    // 与运行时 support/bootstrap.php 一致：加载 config/autoload.php 声明的全局文件
    // （app/functions.php、support/Request.php、support/Response.php）
    foreach ((require BASE_PATH . '/config/autoload.php')['files'] ?? [] as $file) {
        require_once $file;
    }

    // config/route.php 会加载 app/*/route/*.php，Route::group 需要 collector 已就绪
    // （运行时由 Route::load 设置；测试脚手架这里手动初始化，保证 config 加载不报错）
    \Webman\Route::setCollector(new \FastRoute\RouteCollector(
        new \FastRoute\RouteParser\Std(),
        new \FastRoute\DataGenerator\GroupCountBased()
    ));

    // 加载 config/*.php，使 config('status.xxx') 等可用
    Config::load(BASE_PATH . '/config');

    // 与运行时 support/bootstrap.php 保持一致：应用 default_timezone
    date_default_timezone_set(config('app.default_timezone') ?: 'UTC');

    // 初始化 think-orm 的 Db 管理器（绑定容器 + Db::setConfig(config('think-orm'))），
    // 测试里可直接用 \think\facade\Db::table(...)
    \Webman\ThinkOrm\ThinkOrm::start(null);

    // SQLite 表夹具：每次运行先删 runtime/template.sqlite，再按 fixtures/schema.sqlite.sql 重建。
    // Windows 下 dl() 不可用，不靠动态加载扩展：没启用 pdo_sqlite 就直接 fail fast。
    (function () {
        $fixture = __DIR__ . '/fixtures/schema.sqlite.sql';
        if (!is_file($fixture)) {
            return;
        }
        if (!extension_loaded('pdo_sqlite')) {
            fwrite(STDERR, '当前 PHP 未启用 pdo_sqlite，请用 php -d extension=pdo_sqlite tests/run.php 或在 php.ini 启用 extension=pdo_sqlite' . PHP_EOL);
            exit(1);
        }
        $dbFile = BASE_PATH . '/runtime/template.sqlite';
        foreach ([$dbFile, $dbFile . '-wal', $dbFile . '-shm', $dbFile . '-journal'] as $file) {
            if (is_file($file)) {
                unlink($file);
            }
        }
        $dir = dirname($dbFile);
        if (!is_dir($dir)) {
            mkdir($dir, 0777, true);
        }
        $pdo = new \PDO('sqlite:' . $dbFile);
        $pdo->setAttribute(\PDO::ATTR_ERRMODE, \PDO::ERRMODE_EXCEPTION);
        $pdo->exec(file_get_contents($fixture));
    })();

    $GLOBALS['__test_passed'] = 0;
    $GLOBALS['__test_failed'] = 0;
    $GLOBALS['__test_finished'] = false;

    /**
     * 注册并执行一个用例。断言抛异常即判失败，不中断后续用例。
     */
    function test(string $name, callable $fn): void
    {
        try {
            $fn();
            $GLOBALS['__test_passed']++;
        } catch (\Throwable $e) {
            $GLOBALS['__test_failed']++;
            echo 'FAIL ' . $name . ' ' . $e->getMessage() . PHP_EOL;
        }
    }

    /**
     * 严格相等断言（类型与值都一致）。
     */
    function assert_same($expected, $actual, string $msg = ''): void
    {
        if ($expected !== $actual) {
            $reason = 'expected ' . var_export($expected, true) . ', got ' . var_export($actual, true);
            if ($msg !== '') {
                $reason = $msg . ': ' . $reason;
            }
            throw new \RuntimeException($reason);
        }
    }

    /**
     * 断言 $fn 抛出 \app\exception\Http，且解包后的 status / msg 符合预期。
     */
    function assert_throws_http(callable $fn, int $expectedStatus, string $msgContains = ''): void
    {
        try {
            $fn();
        } catch (\app\exception\Http $e) {
            $body = json_decode($e->getMessage(), true);
            if (!is_array($body)) {
                throw new \RuntimeException('Http 异常 message 不是 JSON: ' . $e->getMessage());
            }
            $status = $body['status'] ?? null;
            $msg = (string)($body['msg'] ?? '');
            if ($status !== $expectedStatus) {
                throw new \RuntimeException('expected status ' . $expectedStatus . ', got ' . var_export($status, true));
            }
            if ($msgContains !== '' && !str_contains($msg, $msgContains)) {
                throw new \RuntimeException('expected msg contains ' . var_export($msgContains, true) . ', got ' . var_export($msg, true));
            }
            return;
        } catch (\Throwable $e) {
            throw new \RuntimeException('expected \\app\\exception\\Http, got ' . get_class($e) . ': ' . $e->getMessage());
        }
        throw new \RuntimeException('expected \\app\\exception\\Http to be thrown, but nothing was thrown');
    }

    /**
     * 结束：打印 N passed, M failed 并设置退出码。
     */
    function finish_tests(): void
    {
        if ($GLOBALS['__test_finished']) {
            return;
        }
        $GLOBALS['__test_finished'] = true;

        $last = error_get_last();
        $fatalTypes = [E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR];
        if ($last && in_array($last['type'], $fatalTypes, true)) {
            $GLOBALS['__test_failed']++;
            echo 'FAIL fatal ' . $last['message'] . ' in ' . $last['file'] . ':' . $last['line'] . PHP_EOL;
        }

        echo $GLOBALS['__test_passed'] . ' passed, ' . $GLOBALS['__test_failed'] . ' failed' . PHP_EOL;
        exit($GLOBALS['__test_failed'] ? 1 : 0);
    }

    register_shutdown_function('finish_tests');
}
