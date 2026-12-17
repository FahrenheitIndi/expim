<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Domain;

/** Сколько единиц продажи списано из конкретной партии. */
final readonly class Allocation
{
    public function __construct(
        public int $saleId,
        public int $receiptId,
        public int $quantity,
        public int $unitCost,
    ) {}
}
