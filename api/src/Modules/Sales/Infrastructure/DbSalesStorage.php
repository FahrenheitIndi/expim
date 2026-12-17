<?php

declare(strict_types=1);

namespace App\Modules\Sales\Infrastructure;

use App\Modules\Sales\Application\SaleData;
use App\Modules\Sales\Application\SalesStorage;
use Cycle\Database\DatabaseInterface;
use Override;

final readonly class DbSalesStorage implements SalesStorage
{
    public function __construct(private DatabaseInterface $db) {}

    #[Override]
    public function insert(SaleData $sale, string $source): int
    {
        $id = (int) $this->db->query(
            'INSERT INTO sales (product_id, marketplace, external_id, source, sold_on, quantity, unit_price)
             VALUES (?, ?, ?, ?, ?, ?, ?) RETURNING id',
            [$sale->productId, $sale->marketplace, $sale->externalId, $source, $sale->soldOn, $sale->quantity, $sale->unitPrice],
        )->fetchColumn();
        $this->saveExpenses($id, $sale);

        return $id;
    }

    #[Override]
    public function update(int $id, SaleData $sale): void
    {
        $this->db->execute(
            'UPDATE sales SET product_id = ?, sold_on = ?, quantity = ?, unit_price = ?, updated_at = now() WHERE id = ?',
            [$sale->productId, $sale->soldOn, $sale->quantity, $sale->unitPrice, $id],
        );
        $this->saveExpenses($id, $sale);
    }

    #[Override]
    public function findImported(string $marketplace, string $externalId): ?array
    {
        $row = $this->db->query(
            "SELECT s.*,
                    COALESCE(SUM(e.amount) FILTER (WHERE e.kind = 'commission'), 0)  AS commission,
                    COALESCE(SUM(e.amount) FILTER (WHERE e.kind = 'logistics'), 0)   AS logistics,
                    COALESCE(SUM(e.amount) FILTER (WHERE e.kind = 'advertising'), 0) AS advertising
             FROM sales s LEFT JOIN sale_expenses e ON e.sale_id = s.id
             WHERE s.marketplace = ? AND s.external_id = ?
             GROUP BY s.id",
            [$marketplace, $externalId],
        )->fetch();

        return $row === false ? null : ['id' => (int) $row['id'], 'sale' => new SaleData(
            productId: (int) $row['product_id'],
            marketplace: $row['marketplace'],
            soldOn: $row['sold_on'],
            quantity: (int) $row['quantity'],
            unitPrice: (int) $row['unit_price'],
            commission: (int) $row['commission'],
            logistics: (int) $row['logistics'],
            advertising: (int) $row['advertising'],
            externalId: $row['external_id'],
        )];
    }

    private function saveExpenses(int $saleId, SaleData $sale): void
    {
        $this->db->execute(
            "INSERT INTO sale_expenses (sale_id, kind, amount)
             VALUES (?, 'commission', ?), (?, 'logistics', ?), (?, 'advertising', ?)
             ON CONFLICT (sale_id, kind) DO UPDATE SET amount = EXCLUDED.amount",
            [$saleId, $sale->commission, $saleId, $sale->logistics, $saleId, $sale->advertising],
        );
    }
}
