<?php

declare(strict_types=1);

namespace App\Modules\Sales\Application;

/** Продажа с расходами в едином формате, суммы в копейках. */
final readonly class SaleData
{
    public function __construct(
        public int $productId,
        public string $marketplace,
        public string $soldOn,
        public int $quantity,
        public int $unitPrice,
        public int $commission,
        public int $logistics,
        public int $advertising,
        public ?string $externalId = null,
    ) {}
}
