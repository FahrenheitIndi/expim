<?php

declare(strict_types=1);

namespace App\Application\Bootloader;

use App\Application\Persistence\DbTransaction;
use App\Shared\Transaction;
use Spiral\Boot\Bootloader\Bootloader;

final class PersistenceBootloader extends Bootloader
{
    protected const SINGLETONS = [Transaction::class => DbTransaction::class];
}
