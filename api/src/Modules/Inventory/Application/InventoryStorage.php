<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Application;

use App\Modules\Inventory\Domain\Allocation;
use App\Modules\Inventory\Domain\Batch;

interface InventoryStorage
{
    public function addReceipt(int $productId, string $receivedOn, int $quantity, int $unitCost): int;

    /** @return list<Batch> */
    public function batches(int $productId): array;

    /** @param list<Allocation> $allocations */
    public function replaceAllocations(int $productId, array $allocations): void;
}
