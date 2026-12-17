<?php

declare(strict_types=1);

namespace App\Application;

use App\Application\Bootloader\PersistenceBootloader;
use App\Application\Bootloader\RoutesBootloader;
use App\Modules\Analytics\AnalyticsBootloader;
use App\Modules\Catalog\CatalogBootloader;
use App\Modules\Inventory\InventoryBootloader;
use App\Modules\Marketplace\MarketplaceBootloader;
use App\Modules\Sales\SalesBootloader;
use Override;
use Spiral\Bootloader\Http\JsonPayloadsBootloader;
use Spiral\Bootloader\Http\RouterBootloader;
use Spiral\Console\Bootloader\ConsoleBootloader;
use Spiral\Cycle\Bootloader as CycleBridge;
use Spiral\Framework\Kernel as SpiralKernel;
use Spiral\Monolog\Bootloader\MonologBootloader;
use Spiral\Nyholm\Bootloader\NyholmBootloader;
use Spiral\RoadRunnerBridge\Bootloader\HttpBootloader;
use Spiral\RoadRunnerBridge\Bootloader\LoggerBootloader;
use Spiral\RoadRunnerBridge\Bootloader\RoadRunnerBootloader;
use Spiral\Router\Bootloader\AnnotatedRoutesBootloader;
use Spiral\TemporalBridge\Bootloader\TemporalBridgeBootloader;
use Spiral\Tokenizer\Bootloader\TokenizerBootloader;

final class Kernel extends SpiralKernel
{
    #[Override]
    public function defineBootloaders(): array
    {
        return [
            TokenizerBootloader::class,
            ConsoleBootloader::class,
            MonologBootloader::class,
            RoadRunnerBootloader::class,
            LoggerBootloader::class,
            HttpBootloader::class,
            TemporalBridgeBootloader::class,
            NyholmBootloader::class,
            RouterBootloader::class,
            JsonPayloadsBootloader::class,
            AnnotatedRoutesBootloader::class,
            CycleBridge\DatabaseBootloader::class,
            CycleBridge\MigrationsBootloader::class,
            CycleBridge\CommandBootloader::class,
        ];
    }

    /** Новый модуль подключается одной строкой в этом списке. */
    #[Override]
    public function defineAppBootloaders(): array
    {
        return [
            PersistenceBootloader::class,
            RoutesBootloader::class,
            CatalogBootloader::class,
            InventoryBootloader::class,
            SalesBootloader::class,
            MarketplaceBootloader::class,
            AnalyticsBootloader::class,
        ];
    }

    // Предупреждения об устаревшем коде в библиотеках не должны превращаться в ошибку 500
    #[Override]
    protected function bootstrap(): void
    {
        error_reporting(E_ALL & ~E_DEPRECATED);
        parent::bootstrap();
    }
}
