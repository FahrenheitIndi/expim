<?php

declare(strict_types=1);

namespace App\Modules\Marketplace\Infrastructure;

use App\Modules\Marketplace\Application\ImportJournal;
use Cycle\Database\DatabaseInterface;
use Override;

final readonly class DbImportJournal implements ImportJournal
{
    public function __construct(private DatabaseInterface $db) {}

    #[Override]
    public function open(string $marketplace): int
    {
        return (int) $this->db->query('INSERT INTO import_runs (marketplace) VALUES (?) RETURNING id', [$marketplace])->fetchColumn();
    }

    #[Override]
    public function savePage(int $runId, int $page, string $payload): void
    {
        $this->db->execute(
            'INSERT INTO import_pages (import_run_id, page, payload) VALUES (?, ?, CAST(? AS JSONB)) ON CONFLICT DO NOTHING',
            [$runId, $page, $payload],
        );
    }

    #[Override]
    public function isPageApplied(int $runId, int $page): bool
    {
        return $this->db->query(
            'SELECT applied_at FROM import_pages WHERE import_run_id = ? AND page = ? FOR UPDATE',
            [$runId, $page],
        )->fetchColumn() !== null;
    }

    #[Override]
    public function markPageApplied(int $runId, int $page, array $result, int $unmatched, int $expected): void
    {
        $this->db->execute(
            'UPDATE import_pages SET created_count = ?, updated_count = ?, unchanged_count = ?, unmatched_count = ?,
                    applied_at = now() WHERE import_run_id = ? AND page = ?',
            [$result['created'], $result['updated'], $result['unchanged'], $unmatched, $runId, $page],
        );
        $this->db->execute('UPDATE import_runs SET expected_count = ? WHERE id = ?', [$expected, $runId]);
    }

    #[Override]
    public function finish(int $runId): void
    {
        $this->db->execute(
            "UPDATE import_runs r SET finished_at = now(), status = CASE WHEN r.expected_count = (
                 SELECT SUM(created_count + updated_count + unchanged_count) FROM import_pages WHERE import_run_id = r.id
             ) THEN 'completed' ELSE 'incomplete' END WHERE id = ?",
            [$runId],
        );
    }

    #[Override]
    public function fail(int $runId, string $error): void
    {
        $this->db->execute(
            "UPDATE import_runs SET status = 'failed', error = ?, finished_at = now() WHERE id = ?",
            [mb_substr($error, 0, 500), $runId],
        );
    }

    #[Override]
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
