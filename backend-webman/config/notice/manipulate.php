<?php

$config = [
    'cover' => ['max_count' => 1, 'max_size' => 2 * 1024 * 1024, 'allow_ext' => ['jpg', 'jpeg', 'png', 'webp']],
    'list' => ['page_size' => 20],
];
// webman 不会自动合并 app/<模块>/config，这里手动合并本模块覆盖值
$override = dirname(__DIR__, 2) . '/app/notice/config/manipulate.php';
if (is_file($override)) {
    $config = array_replace_recursive($config, require $override);
}
return $config;
