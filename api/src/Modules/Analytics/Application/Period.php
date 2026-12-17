<?php

declare(strict_types=1);

namespace App\Modules\Analytics\Application;

use App\Shared\Input;
use App\Shared\RuleViolation;

/** Период отчёта, обе границы включительно и необязательны. */
final readonly class Period
{
    public function __construct(public ?string $from = null, public ?string $to = null)
    {
        if ($from !== null && $to !== null && $from > $to) {
            throw new RuleViolation('Начало периода позже его конца');
        }
    }

    public static function fromInput(Input $input): self
    {
        return new self($input->optionalDate('from', 'Начало периода'), $input->optionalDate('to', 'Конец периода'));
    }
}
