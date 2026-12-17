<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Infrastructure;

use App\Modules\Inventory\Application\InventoryStorage;
use App\Modules\Inventory\Domain\Batch;
use Cycle\Database\DatabaseInterface;
use Override;

final readonly class DbInventoryStorage implements InventoryStorage
{
    public function __construct(private DatabaseInterface $db) {}

    #[Override]
    public function addReceipt(int $productId, string $receivedOn, int $quantity, int $unitCost): int
    {
        return (int) $this->db->query(
            'INSERT INTO receipts (product_id, received_on, quantity, unit_cost) VALUES (?, ?, ?, ?) RETURNING id',
            [$productId, $receivedOn, $quantity, $unitCost],
        )->fetchColumn();
    }

    #[Override]
    public function batches(int $productId): array
    {
        return array_map(
            static fn(array $r): Batch => new Batch((int) $r['id'], $r['received_on'], (int) $r['quantity'], (int) $r['unit_cost']),
            $this->db->query('SELECT id, received_on, quantity, unit_cost FROM receipts WHERE product_id = ?', [$productId])->fetchAll(),
        );
    }

    #[Override]
    public function replaceAllocations(int $productId, array $allocations): void
    {
        $this->db->execute(
            'DELETE FROM fifo_allocations WHERE receipt_id IN (SELECT id FROM receipts WHERE product_id = ?)',
            [$productId],
        );

        foreach (array_chunk($allocations, 1000) as $chunk) {
            $params = [];
            foreach ($chunk as $a) {
                array_push($params, $a->saleId, $a->receiptId, $a->quantity, $a->unitCost);
            }
            $this->db->execute(
                'INSERT INTO fifo_allocations (sale_id, receipt_id, quantity, unit_cost) VALUES '
                    . implode(', ', array_fill(0, \count($chunk), '(?, ?, ?, ?)')),
                $params,
            );
        }
    }
}
