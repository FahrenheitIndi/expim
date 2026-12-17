<?php

declare(strict_types=1);

namespace App\Shared;

use DateTimeImmutable;

/** Разбор входных данных HTTP с понятными сообщениями об ошибках. */
final readonly class Input
{
    private const int MAX = 1_000_000_000;

    /** @param array<array-key, mixed> $data */
    public function __construct(private array $data) {}

    public function int(string $key, string $label, int $min = 0): int
    {
        $value = filter_var($this->data[$key] ?? null, FILTER_VALIDATE_INT);
        if ($value === false || $value < $min || $value > self::MAX) {
            throw new RuleViolation("{$label}: укажите целое число не меньше {$min}");
        }

        return $value;
    }

    public function optionalInt(string $key, string $label): ?int
    {
        return ($this->data[$key] ?? '') === '' ? null : $this->int($key, $label);
    }

    public function date(string $key, string $label): string
    {
        $value = $this->data[$key] ?? null;
        $date = \is_string($value) ? DateTimeImmutable::createFromFormat('!Y-m-d', $value) : false;
        if ($date === false || $date->format('Y-m-d') !== $value) {
            throw new RuleViolation("{$label}: укажите дату");
        }

        return $value;
    }

    public function optionalDate(string $key, string $label): ?string
    {
        return ($this->data[$key] ?? '') === '' ? null : $this->date($key, $label);
    }

    /** @param list<string> $allowed */
    public function oneOf(string $key, string $label, array $allowed): string
    {
        $value = $this->data[$key] ?? null;
        if (!\is_string($value) || !\in_array($value, $allowed, true)) {
            throw new RuleViolation("{$label}: недопустимое значение");
        }

        return $value;
    }

    public function optionalString(string $key): ?string
    {
        $value = $this->data[$key] ?? null;

        return \is_string($value) && $value !== '' ? $value : null;
    }
}
