<?php

declare(strict_types=1);

namespace App\Modules\Marketplace\Application;

/** Операция площадки в общем формате, товар ещё не сопоставлен. Суммы в копейках. */
final readonly class ExternalSale
{
    public function __construct(
        public string $externalId,
        public string $listingId,
        public string $soldOn,
        public int $quantity,
        public int $unitPrice,
        public int $commission,
        public int $logistics,
        public int $advertising,
    ) {}
}
