<?php

declare(strict_types=1);

use Spiral\TemporalBridge\Config\ClientConfig;
use Spiral\TemporalBridge\Config\ConnectionConfig;
use Temporal\Client\ClientOptions;
use Temporal\Client\GRPC\Context;

return [
    'client' => 'default',
    'clients' => [
        'default' => new ClientConfig(
            connection: new ConnectionConfig(address: env('TEMPORAL_ADDRESS', 'temporal:7233')),
            options: new ClientOptions()->withNamespace('default'),
            // Если Temporal недоступен, пользователь получает ответ через несколько секунд
            context: Context::default()->withTimeout(5),
        ),
    ],
    'defaultWorker' => 'default',
    'workers' => [],
];
