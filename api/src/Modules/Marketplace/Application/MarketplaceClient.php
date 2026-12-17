<?php

declare(strict_types=1);

namespace App\Modules\Marketplace\Application;

/** Адаптер площадки. Новая площадка подключается новой реализацией. */
interface MarketplaceClient
{
    /**
     * Ответ площадки без изменений, он сохраняется как есть.
     *
     * @param bool $correction имитировать ответ, в котором площадка изменила прошлые операции
     */
    public function fetch(int $page, bool $correction): string;

    public function parse(string $payload): SalesPage;
}
