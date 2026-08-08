<?php

declare(strict_types=1);

// Database connection settings. Override any value with an environment variable,
// e.g. DB_HOST, DB_PASS — handy for CI or a shared classroom server.
return [
    'host'    => getenv('DB_HOST') ?: '127.0.0.1',
    'port'    => getenv('DB_PORT') ?: '3306',
    'dbname'  => getenv('DB_NAME') ?: 'webe_lab',
    'user'    => getenv('DB_USER') ?: 'root',
    'pass'    => getenv('DB_PASS') ?: '123456',
    'charset' => 'utf8mb4',
];
