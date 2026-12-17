<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Application;

interface ProductCatalog
{
    /** @return list<array{id: int, sku: string, name: string}> */
    public function products(): array;

    /** @return list<array{code: string, name: string}> */
    public function marketplaces(): array;

    /**
     * Блокирует товар до конца транзакции: операции одного товара выполняются
     * по очереди, иначе два одновременных пересчёта FIFO испортят друг друга.
     */
    public function lock(int $productId): void;

    public function findByListing(string $marketplace, string $externalId): ?int;
}
