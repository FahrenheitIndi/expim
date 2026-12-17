<?php

declare(strict_types=1);

namespace App\Modules\Sales\Application;

interface SalesStorage
{
    public function insert(SaleData $sale, string $source): int;

    public function update(int $id, SaleData $sale): void;

    /** @return array{id: int, sale: SaleData}|null */
    public function findImported(string $marketplace, string $externalId): ?array;
}
