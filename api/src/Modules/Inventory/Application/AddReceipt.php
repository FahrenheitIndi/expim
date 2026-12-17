<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Application;

use App\Modules\Catalog\Application\ProductCatalog;
use App\Shared\Transaction;

final readonly class AddReceipt
{
    public function __construct(
        private Transaction $transaction,
        private ProductCatalog $catalog,
        private InventoryStorage $storage,
        private StockLedger $ledger,
    ) {}

    public function __invoke(int $productId, string $receivedOn, int $quantity, int $unitCost): int
    {
        return $this->transaction->run(function () use ($productId, $receivedOn, $quantity, $unitCost): int {
            $this->catalog->lock($productId);
            $id = $this->storage->addReceipt($productId, $receivedOn, $quantity, $unitCost);
            $this->ledger->rebuild($productId);

            return $id;
        });
    }
}
