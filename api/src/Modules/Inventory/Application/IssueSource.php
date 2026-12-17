<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Application;

use App\Modules\Inventory\Domain\Issue;

/** Порт: откуда Inventory узнаёт о расходе товара. Реализует модуль Sales. */
interface IssueSource
{
    /** @return list<Issue> */
    public function issues(int $productId): array;
}
