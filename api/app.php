<?php

declare(strict_types=1);

use App\Application\Kernel;

ini_set('display_errors', 'stderr');
error_reporting(E_ALL & ~E_DEPRECATED);

require_once __DIR__ . '/vendor/autoload.php';

$app = Kernel::create(directories: [
    'root' => __DIR__,
    'app' => __DIR__ . '/src',
    'config' => __DIR__ . '/config',
])->run();

exit((int) $app->serve());
