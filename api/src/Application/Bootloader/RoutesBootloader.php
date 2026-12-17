<?php

declare(strict_types=1);

namespace App\Application\Bootloader;

use App\Application\Http\ErrorMiddleware;
use App\Application\Http\SpaMiddleware;
use Override;
use Spiral\Bootloader\Http\RoutesBootloader as BaseRoutesBootloader;
use Spiral\Http\Middleware\JsonPayloadMiddleware;

/** Сами маршруты объявлены атрибутами в контроллерах модулей. */
final class RoutesBootloader extends BaseRoutesBootloader
{
    #[Override]
    protected function globalMiddleware(): array
    {
        return [SpaMiddleware::class, ErrorMiddleware::class, JsonPayloadMiddleware::class];
    }

    #[Override]
    protected function middlewareGroups(): array
    {
        return ['web' => []];
    }
}
