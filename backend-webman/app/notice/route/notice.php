<?php

use Webman\Route;

Route::group('/notice/api', function () {
    $path = '\app\notice\controller\Notice@';

    Route::post('/notice/list', $path . 'list');
    Route::post('/notice/detail', $path . 'detail');
    Route::post('/notice/create', $path . 'create');
    Route::post('/notice/update', $path . 'update');
    Route::post('/notice/delete', $path . 'delete');
    Route::post('/notice/upload-cover', $path . 'uploadCover');
})->middleware([]);
