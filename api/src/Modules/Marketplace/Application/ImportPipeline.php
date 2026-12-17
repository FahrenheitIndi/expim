<?php

declare(strict_types=1);

namespace App\Modules\Marketplace\Application;

use App\Modules\Catalog\Application\ProductCatalog;
use App\Modules\Sales\Application\ImportSales;
use App\Modules\Sales\Application\SaleData;
use Cycle\Database\DatabaseInterface;

/** Шаги импорта. Каждый можно безопасно повторить, порядок задаёт воркфлоу. */
final readonly class ImportPipeline
{
    public function __construct(
        private DatabaseInterface $db,
        private ClientRegistry $clients,
        private ProductCatalog $catalog,
        private ImportSales $importSales,
    ) {}

    public function open(string $marketplace): int
    {
        $this->clients->get($marketplace);

        return (int) $this->db->query('INSERT INTO import_runs (marketplace) VALUES (?) RETURNING id', [$marketplace])->fetchColumn();
    }

    /** Загружает и применяет одну страницу. Возвращает true, если есть следующая. */
    public function page(int $runId, string $marketplace, int $page, bool $correction): bool
    {
        $client = $this->clients->get($marketplace);
        $payload = $client->fetch($page, $correction);

        // Сырой ответ сохраняется до разбора: если формат изменился, он останется для анализа
        $this->db->execute(
            'INSERT INTO import_pages (import_run_id, page, payload) VALUES (?, ?, CAST(? AS JSONB)) ON CONFLICT DO NOTHING',
            [$runId, $page, $payload],
        );
        $parsed = $client->parse($payload);

        $this->db->transaction(function () use ($runId, $marketplace, $page, $parsed): void {
            $applied = $this->db->query(
                'SELECT applied_at FROM import_pages WHERE import_run_id = ? AND page = ? FOR UPDATE',
                [$runId, $page],
            )->fetchColumn();
            if ($applied !== null) {
                return; // повтор шага после сбоя: страница уже применена
            }

            $sales = [];
            $unmatched = 0;
            foreach ($parsed->sales as $sale) {
                $productId = $this->catalog->findByListing($marketplace, $sale->listingId);
                if ($productId === null) {
                    $unmatched++;
                    continue;
                }
                $sales[] = new SaleData(
                    $productId,
                    $marketplace,
                    $sale->soldOn,
                    $sale->quantity,
                    $sale->unitPrice,
                    $sale->commission,
                    $sale->logistics,
                    $sale->advertising,
                    $sale->externalId,
                );
            }

            $result = ($this->importSales)($sales);
            $this->db->execute(
                'UPDATE import_pages SET created_count = ?, updated_count = ?, unchanged_count = ?, unmatched_count = ?,
                        applied_at = now() WHERE import_run_id = ? AND page = ?',
                [$result['created'], $result['updated'], $result['unchanged'], $unmatched, $runId, $page],
            );
            $this->db->execute('UPDATE import_runs SET expected_count = ? WHERE id = ?', [$parsed->total, $runId]);
        });

        return $parsed->hasNext;
    }

    /** Загрузка полная, если записаны все операции, о которых сообщила площадка. */
    public function finish(int $runId): void
    {
        $this->db->execute(
            "UPDATE import_runs r SET finished_at = now(), status = CASE WHEN r.expected_count = (
                 SELECT SUM(created_count + updated_count + unchanged_count) FROM import_pages WHERE import_run_id = r.id
             ) THEN 'completed' ELSE 'incomplete' END WHERE id = ?",
            [$runId],
        );
    }

    public function fail(int $runId, string $error): void
    {
        $this->db->execute(
            "UPDATE import_runs SET status = 'failed', error = ?, finished_at = now() WHERE id = ?",
            [mb_substr($error, 0, 500), $runId],
        );
    }

    /** @return list<array<string, mixed>> */
    public function runs(): array
    {
        return $this->db->query(
            'SELECT r.id, r.marketplace, r.status, r.expected_count, r.error, r.started_at, r.finished_at,
                    COALESCE(SUM(p.created_count), 0)::BIGINT AS created, COALESCE(SUM(p.updated_count), 0)::BIGINT AS updated,
                    COALESCE(SUM(p.unchanged_count), 0)::BIGINT AS unchanged, COALESCE(SUM(p.unmatched_count), 0)::BIGINT AS unmatched
             FROM import_runs r LEFT JOIN import_pages p ON p.import_run_id = r.id
             GROUP BY r.id ORDER BY r.id DESC LIMIT 20',
        )->fetchAll();
    }
}
