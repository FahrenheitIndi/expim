<?php

declare(strict_types=1);

namespace App\Modules\Sales;

use App\Modules\Inventory\Application\IssueSource;
use App\Modules\Sales\Application\SalesStorage;
use App\Modules\Sales\Infrastructure\DbSalesStorage;
use App\Modules\Sales\Infrastructure\SaleIssueSource;
use Spiral\Boot\Bootloader\Bootloader;

final class SalesBootloader extends Bootloader
{
    protected const SINGLETONS = [
        SalesStorage::class => DbSalesStorage::class,
        IssueSource::class => SaleIssueSource::class,
    ];
}
