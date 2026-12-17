<?php

declare(strict_types=1);

namespace App\Modules\Catalog;

use App\Modules\Catalog\Application\ProductCatalog;
use App\Modules\Catalog\Infrastructure\DbProductCatalog;
use Spiral\Boot\Bootloader\Bootloader;

final class CatalogBootloader extends Bootloader
{
    protected const SINGLETONS = [ProductCatalog::class => DbProductCatalog::class];
}
