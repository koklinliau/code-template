<?php

// ThinkPHP 8 路由文件（应用启动时自动加载 route/*.php，无需像 webman 那样在 config/route.php 里手工列模块）
use think\facade\Route;

Route::group('notice/api', function () {
    // 控制器写法：'完整类名@方法名'（含 \ 或 @ 时走 CallbackDispatch，按类名直接定位）
    // 注意：'子目录.类名/方法名' 写法走 ControllerDispatch，会被解析成 app\controller\子目录\类名，
    // 定位不到 app\notice\controller\Notice，所以这里必须写完整类名
    Route::post('notice/list', '\app\notice\controller\Notice@list');
    Route::post('notice/detail', '\app\notice\controller\Notice@detail');
    Route::post('notice/create', '\app\notice\controller\Notice@create');
    Route::post('notice/update', '\app\notice\controller\Notice@update');
    Route::post('notice/delete', '\app\notice\controller\Notice@delete');
    Route::post('notice/upload-cover', '\app\notice\controller\Notice@uploadCover');
})->middleware(\think\middleware\SessionInit::class);
