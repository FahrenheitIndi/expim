<?php

declare(strict_types=1);

namespace App\Modules\Inventory;

use App\Modules\Inventory\Application\InventoryStorage;
use App\Modules\Inventory\Infrastructure\DbInventoryStorage;
use Spiral\Boot\Bootloader\Bootloader;

final class InventoryBootloader extends Bootloader
{
    protected const SINGLETONS = [InventoryStorage::class => DbInventoryStorage::class];
}
