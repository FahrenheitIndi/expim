<?php

declare(strict_types=1);

namespace App\Modules\Sales\Application;

use App\Shared\RuleViolation;

final class InsufficientStock extends RuleViolation
{
    public function __construct(int $missing)
    {
        parent::__construct("Не хватает товара: {$missing} шт. На дату продажи или для более поздних продаж нет остатка");
    }
}
