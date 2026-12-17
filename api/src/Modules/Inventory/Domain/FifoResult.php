<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Domain;

final readonly class FifoResult
{
    /**
     * @param list<Allocation> $allocations
     * @param int $shortage сколько проданных единиц осталось без партии
     */
    public function __construct(
        public array $allocations,
        public int $shortage,
    ) {}
}
