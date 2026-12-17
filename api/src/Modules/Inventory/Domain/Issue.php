<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Domain;

/** Расход товара, которому нужна себестоимость. Сейчас это продажа. */
final readonly class Issue
{
    public function __construct(
        public int $saleId,
        public string $issuedOn,
        public int $quantity,
    ) {}
}
