<?php

declare(strict_types=1);

use Monolog\Level;

return [
    // Обработчик RoadRunner слушает только этот канал: в другом ошибки потерялись бы
    'default' => 'roadrunner',
    'globalLevel' => Level::Info,
];
