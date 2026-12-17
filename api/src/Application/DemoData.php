<?php

declare(strict_types=1);

namespace App\Application;

use App\Modules\Inventory\Application\AddReceipt;
use App\Modules\Sales\Application\AddSale;
use App\Modules\Sales\Application\SaleData;
use Cycle\Database\DatabaseInterface;

/** Данные из тестового задания. Год в задании не указан, принят 2026. */
final readonly class DemoData
{
    public function __construct(
        private DatabaseInterface $db,
        private AddReceipt $addReceipt,
        private AddSale $addSale,
    ) {}

    public function reset(): void
    {
        $this->db->execute('TRUNCATE products, marketplaces RESTART IDENTITY CASCADE');
    }

    public function load(): bool
    {
        if ($this->db->query('SELECT 1 FROM products LIMIT 1')->fetch() !== false) {
            return false;
        }

        $this->db->transaction(function (): void {
            $this->db->execute("INSERT INTO marketplaces (code, name) VALUES ('ozon', 'Ozon'), ('wb', 'Wildberries')");
            $a = $this->product('A-001', 'Товар А', ['ozon' => 'OZ-A-100', 'wb' => '700100']);
            $b = $this->product('B-001', 'Товар Б', ['ozon' => 'OZ-B-200', 'wb' => '700200']);

            ($this->addReceipt)($a, '2026-12-01', 1, 800_00);
            ($this->addReceipt)($a, '2026-12-03', 3, 1000_00);
            ($this->addReceipt)($b, '2026-12-04', 5, 600_00);

            ($this->addSale)(new SaleData($a, 'ozon', '2026-12-05', 2, 1500_00, 300_00, 100_00, 150_00, '0001-1:OZ-A-100'), 'demo');
            ($this->addSale)(new SaleData($a, 'wb', '2026-12-06', 1, 1500_00, 150_00, 50_00, 100_00, 'wb-srid-1'), 'demo');
            ($this->addSale)(new SaleData($b, 'ozon', '2026-12-07', 2, 1200_00, 240_00, 120_00, 80_00, '0002-1:OZ-B-200'), 'demo');
        });

        return true;
    }

    /** @param array<string, string> $listings */
    private function product(string $sku, string $name, array $listings): int
    {
        $id = (int) $this->db->query('INSERT INTO products (sku, name) VALUES (?, ?) RETURNING id', [$sku, $name])->fetchColumn();
        foreach ($listings as $marketplace => $externalId) {
            $this->db->execute(
                'INSERT INTO product_listings (product_id, marketplace, external_id) VALUES (?, ?, ?)',
                [$id, $marketplace, $externalId],
            );
        }

        return $id;
    }
}
