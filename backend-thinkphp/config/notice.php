<?php

// ThinkPHP 8 单层配置文件：App::loadConfig() 扫 config/*.php，并以文件名（notice）作为一级配置键。
// 返回嵌套 manipulate 后，业务层读取路径与 webman 版完全一致：config('notice.manipulate.cover.max_count')。
// 注意：ThinkPHP 没有 webman 的 config/<模块>/ 子目录加载机制与 app.php 开关，
// 也不自动合并 app/<模块>/config/manipulate.php；要覆盖限额直接改这里（或改用 env()）。
return [
    'manipulate' => [
        'cover' => [
            'max_count' => 1,
            'max_size' => 2 * 1024 * 1024,
            'allow_ext' => ['jpg', 'jpeg', 'png', 'webp'],
        ],
        'list' => [
            'page_size' => 20,
        ],
    ],
];
