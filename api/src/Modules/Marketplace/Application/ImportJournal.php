<?php

declare(strict_types=1);

namespace App\Modules\Marketplace\Application;

/** Журнал загрузок: сырые ответы площадок и результат каждой страницы. */
interface ImportJournal
{
    public function open(string $marketplace): int;

    public function savePage(int $runId, int $page, string $payload): void;

    /** Блокирует страницу до конца транзакции, чтобы два повтора не применили её одновременно. */
    public function isPageApplied(int $runId, int $page): bool;

    /**
     * @param array{created: int, updated: int, unchanged: int} $result
     * @param int $unmatched операции, товар которых не найден
     * @param int $expected сколько операций заявила площадка на всю загрузку
     */
    public function markPageApplied(int $runId, int $page, array $result, int $unmatched, int $expected): void;

    /** Загрузка полная, если записаны все операции, о которых сообщила площадка. */
    public function finish(int $runId): void;

    public function fail(int $runId, string $error): void;

    /** @return list<array<string, mixed>> последние загрузки, новые сверху */
    public function runs(): array;
}
