<?php

// ThinkPHP 8 路由文件（应用启动时自动加载 route/*.php，无需像 webman 那样在 config/route.php 里手工列模块）
use think\facade\Route;

Route::group('notice/api', function () {
    // 控制器写法：子目录.类名/方法名 → app\notice\controller\Notice::list()
    Route::post('notice/list', 'notice.Notice/list');
    Route::post('notice/detail', 'notice.Notice/detail');
    Route::post('notice/create', 'notice.Notice/create');
    Route::post('notice/update', 'notice.Notice/update');
    Route::post('notice/delete', 'notice.Notice/delete');
    Route::post('notice/upload-cover', 'notice.Notice/uploadCover');
})->middleware(\think\middleware\SessionInit::class);
