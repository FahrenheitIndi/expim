<?php

declare(strict_types=1);

namespace App\Modules\Sales\Application;

use App\Modules\Catalog\Application\ProductCatalog;
use App\Modules\Inventory\Application\StockLedger;
use Cycle\Database\DatabaseInterface;

/**
 * Запись продаж с площадки. Повтор ничего не меняет, изменённая операция
 * обновляет свою запись. Нехватка остатка не ошибка: продажа уже состоялась,
 * отчёт покажет её с пометкой «нет себестоимости».
 */
final readonly class ImportSales
{
    public function __construct(
        private DatabaseInterface $db,
        private ProductCatalog $catalog,
        private SalesStorage $sales,
        private StockLedger $ledger,
    ) {}

    /**
     * @param list<SaleData> $batch
     * @return array{created: int, updated: int, unchanged: int}
     */
    public function __invoke(array $batch): array
    {
        return $this->db->transaction(function () use ($batch): array {
            $products = [];
            foreach ($batch as $sale) {
                $products[$sale->productId] = true;
                // Операцию могли перенести на другой товар: пересчитать нужно оба
                $previous = $this->sales->findImported($sale->marketplace, (string) $sale->externalId);
                if ($previous !== null) {
                    $products[$previous['sale']->productId] = true;
                }
            }
            // Единый порядок блокировок, чтобы параллельные импорты не заблокировали друг друга
            ksort($products);
            foreach (array_keys($products) as $productId) {
                $this->catalog->lock($productId);
            }

            $result = ['created' => 0, 'updated' => 0, 'unchanged' => 0];
            $touched = [];
            foreach ($batch as $sale) {
                $existing = $this->sales->findImported($sale->marketplace, (string) $sale->externalId);
                if ($existing === null) {
                    $this->sales->insert($sale, 'import');
                    $result['created']++;
                } elseif ($existing['sale'] == $sale) { // сравнение по значениям полей
                    $result['unchanged']++;
                    continue;
                } else {
                    $this->sales->update($existing['id'], $sale);
                    $touched[$existing['sale']->productId] = true;
                    $result['updated']++;
                }
                $touched[$sale->productId] = true;
            }

            foreach (array_keys($touched) as $productId) {
                $this->ledger->rebuild($productId);
            }

            return $result;
        });
    }
}
