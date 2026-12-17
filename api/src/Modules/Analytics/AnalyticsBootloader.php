<?php

declare(strict_types=1);

namespace App\Modules\Analytics;

use Spiral\Boot\Bootloader\Bootloader;

/** Только чтение: модуль ничего не предоставляет другим, его отчёты доступны по HTTP. */
final class AnalyticsBootloader extends Bootloader {}
