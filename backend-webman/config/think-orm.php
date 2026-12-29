<?php

return [
    // 测试默认走 sqlite 样板库（tests/bootstrap.php 每次重建 runtime/template.sqlite）；
    // 连真实项目 MySQL 时设环境变量 DB_TYPE=mysql，并执行 sql_version/v1_init.sql
    'default' => getenv('DB_TYPE') ?: 'sqlite',
    'connections' => [
        'sqlite' => [
            'type' => 'sqlite',
            'database' => base_path() . '/runtime/template.sqlite',
            'prefix' => '',
            'params' => [],
            'pool' => [
                'max_connections' => 5,
                'min_connections' => 1,
                'wait_timeout' => 3,
                'idle_timeout' => 60,
                'heartbeat_interval' => 50,
            ],
        ],
        // 真实项目照抄这一段（库名 code_template、utf8mb4）
        'mysql' => [
            'type' => 'mysql',
            'hostname' => getenv('DB_HOST') ?: '127.0.0.1',
            'database' => 'code_template',
            'username' => getenv('DB_USERNAME') ?: 'root',
            'password' => getenv('DB_PASSWORD') ?: '',
            'hostport' => getenv('DB_PORT') ?: '3306',
            'params' => [
                \PDO::ATTR_TIMEOUT => 3,
            ],
            'charset' => 'utf8mb4',
            'prefix' => '',
            'break_reconnect' => true,
            'pool' => [
                'max_connections' => 5,
                'min_connections' => 1,
                'wait_timeout' => 3,
                'idle_timeout' => 60,
                'heartbeat_interval' => 50,
            ],
        ],
    ],
    'paginator' => '',
];
