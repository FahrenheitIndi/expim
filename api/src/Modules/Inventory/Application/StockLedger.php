<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Application;

use App\Modules\Inventory\Domain\FifoAllocator;
use App\Modules\Inventory\Domain\FifoResult;

/**
 * Пересчёт списаний товара. Вызывается в транзакции, где товар уже
 * заблокирован через ProductCatalog::lock().
 */
final readonly class StockLedger
{
    public function __construct(
        private InventoryStorage $storage,
        private IssueSource $issues,
    ) {}

    /** Сколько проданных единиц не обеспечено партиями. */
    public function shortage(int $productId): int
    {
        return $this->calculate($productId)->shortage;
    }

    /** Пересчитывает всю историю товара, поэтому операции задним числом учитываются верно. */
    public function rebuild(int $productId): int
    {
        $result = $this->calculate($productId);
        $this->storage->replaceAllocations($productId, $result->allocations);

        return $result->shortage;
    }

    private function calculate(int $productId): FifoResult
    {
        return FifoAllocator::allocate($this->storage->batches($productId), $this->issues->issues($productId));
    }
}
