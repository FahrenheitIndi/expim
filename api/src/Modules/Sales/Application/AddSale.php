<?php

declare(strict_types=1);

namespace App\Modules\Sales\Application;

use App\Modules\Catalog\Application\ProductCatalog;
use App\Modules\Inventory\Application\StockLedger;
use Cycle\Database\DatabaseInterface;

/** Ручной ввод продажи: продать больше остатка нельзя, в том числе задним числом. */
final readonly class AddSale
{
    public function __construct(
        private DatabaseInterface $db,
        private ProductCatalog $catalog,
        private SalesStorage $sales,
        private StockLedger $ledger,
    ) {}

    public function __invoke(SaleData $sale, string $source = 'manual'): int
    {
        return $this->db->transaction(function () use ($sale, $source): int {
            $this->catalog->lock($sale->productId);
            // Нехватка могла остаться от импорта, новая продажа не должна её увеличить
            $before = $this->ledger->shortage($sale->productId);
            $id = $this->sales->insert($sale, $source);
            $added = $this->ledger->rebuild($sale->productId) - $before;

            return $added > 0 ? throw new InsufficientStock($added) : $id;
        });
    }
}
