<?php

declare(strict_types=1);

namespace App\Modules\Analytics\Infrastructure;

use App\Modules\Analytics\Application\Period;
use Cycle\Database\DatabaseInterface;

final readonly class Reports
{
    /** Из каких видов операций складывается показатель. */
    public const array METRICS = [
        'revenue' => 'revenue',
        'cogs' => 'cogs',
        'commission' => 'commission',
        'logistics' => 'logistics',
        'advertising' => 'advertising',
        'expenses' => 'commission,logistics,advertising',
        'profit' => 'revenue,cogs,commission,logistics,advertising',
    ];

    public function __construct(private DatabaseInterface $db) {}

    /** @return array{total: array<string, mixed>, products: list<array<string, mixed>>, marketplaces: list<array<string, mixed>>, cells: list<array<string, mixed>>} */
    public function profit(Period $period): array
    {
        $report = ['total' => [], 'products' => [], 'marketplaces' => [], 'cells' => []];
        foreach ($this->select('profit_report', ['from' => $period->from, 'to' => $period->to]) as $row) {
            ['by_product' => $byProduct, 'by_marketplace' => $byMarketplace] = $row;
            unset($row['by_product'], $row['by_marketplace']);
            match (true) {
                $byProduct && $byMarketplace => $report['cells'][] = $row,
                $byProduct => $report['products'][] = $row,
                $byMarketplace => $report['marketplaces'][] = $row,
                default => $report['total'] = $row,
            };
        }

        return $report;
    }

    /** @return list<array<string, mixed>> */
    public function operations(Period $period, string $metric, ?int $productId = null, ?string $marketplace = null): array
    {
        return $this->select('operations', [
            'from' => $period->from,
            'to' => $period->to,
            'product' => $productId,
            'marketplace' => $marketplace,
            'kinds' => self::METRICS[$metric],
        ]);
    }

    /** @return list<array<string, mixed>> */
    public function sales(Period $period): array
    {
        return $this->select('sales', ['from' => $period->from, 'to' => $period->to]);
    }

    /** @return list<array<string, mixed>> */
    public function receipts(Period $period): array
    {
        return $this->select('batches', ['from' => $period->from, 'to' => $period->to]);
    }

    /**
     * Остатки на конец периода. Начало периода не важно: товар мог поступить раньше.
     *
     * @return array{quantity: int, cost: int, batches: list<array<string, mixed>>}
     */
    public function stock(Period $period): array
    {
        $batches = array_values(array_filter(
            $this->select('batches', ['from' => null, 'to' => $period->to]),
            static fn(array $batch): bool => $batch['remaining'] > 0,
        ));

        return [
            'quantity' => array_sum(array_column($batches, 'remaining')),
            'cost' => array_sum(array_column($batches, 'remaining_cost')),
            'batches' => $batches,
        ];
    }

    /**
     * @param array<string, int|string|null> $params
     * @return list<array<string, mixed>>
     */
    private function select(string $file, array $params): array
    {
        $sql = (string) file_get_contents(__DIR__ . "/Sql/{$file}.sql");
        // Комментарии не нужны серверу, а PDO мог бы принять текст в них за параметры
        return $this->db->query((string) preg_replace('/--.*$/m', '', $sql), $params)->fetchAll();
    }
}
