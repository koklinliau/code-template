<?php
/**
 * This file is part of webman.
 *
 * Licensed under The MIT License
 * For full copyright and license information, please see the MIT-LICENSE.txt
 * Redistributions of files must retain the above copyright notice.
 *
 * @author    walkor<walkor@workerman.net>
 * @copyright walkor<walkor@workerman.net>
 * @link      http://www.workerman.net/
 * @license   http://www.opensource.org/licenses/mit-license.php MIT License
 */

use Webman\Route;

Route::disableDefaultRoute();

// 有哪些应用（后续任务在此增补 notice、ticket）
$app_list = ['notice', 'ticket'];

foreach ($app_list as $app) {
    $path = app_path($app . '/' . 'route');

    if (is_dir($path)) {
        foreach (scandir($path) as $file) {
            if (!in_array($file, ['.', '..']) && pathinfo($file, PATHINFO_EXTENSION) === 'php') {
                require_once $path . '/' . $file;
            }
        }
    }
}
