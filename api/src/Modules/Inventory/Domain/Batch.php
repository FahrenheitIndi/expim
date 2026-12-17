<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Domain;

/** Партия товара: одно поступление по одной цене. */
final readonly class Batch
{
    public function __construct(
        public int $receiptId,
        public string $receivedOn,
        public int $quantity,
        public int $unitCost,
    ) {}
}
