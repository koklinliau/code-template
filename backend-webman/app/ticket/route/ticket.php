<?php

use Webman\Route;

Route::group('/ticket/api', function () {
    $path = '\app\ticket\controller\Ticket@';

    Route::post('/ticket/submit', $path . 'submit');
    Route::post('/ticket/accept', $path . 'accept');
    Route::post('/ticket/complete', $path . 'complete');
    Route::post('/ticket/cancel', $path . 'cancel');
    Route::post('/ticket/list', $path . 'list');
    Route::post('/ticket/detail', $path . 'detail');
})->middleware([]);
