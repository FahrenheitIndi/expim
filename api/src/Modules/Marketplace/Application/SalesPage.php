<?php

declare(strict_types=1);

namespace App\Modules\Marketplace\Application;

final readonly class SalesPage
{
    /**
     * @param list<ExternalSale> $sales
     * @param int $total сколько операций площадка заявила на весь запрос
     */
    public function __construct(
        public array $sales,
        public int $total,
        public bool $hasNext,
    ) {}
}
