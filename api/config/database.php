<?php

declare(strict_types=1);

use Cycle\Database\Config;

return [
    'default' => 'default',
    'databases' => ['default' => ['driver' => 'postgres']],
    'drivers' => [
        'postgres' => new Config\PostgresDriverConfig(
            connection: new Config\Postgres\TcpConnectionConfig(
                database: env('DB_DATABASE', 'expim'),
                host: env('DB_HOST', 'postgres'),
                port: (int) env('DB_PORT', 5432),
                user: env('DB_USERNAME', 'expim'),
                password: env('DB_PASSWORD', 'expim'),
            ),
        ),
    ],
];
