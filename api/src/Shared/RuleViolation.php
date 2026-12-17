<?php

declare(strict_types=1);

namespace App\Shared;

use DomainException;

/** Нарушение бизнес-правила: текст показывается пользователю. */
class RuleViolation extends DomainException
{
    public function __construct(string $message, public readonly int $status = 422)
    {
        parent::__construct($message);
    }
}
