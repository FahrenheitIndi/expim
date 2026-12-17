<?php

declare(strict_types=1);

namespace App\Shared;

/** Порт: сценарий сам решает, что выполнить целиком, но не знает, чем это обеспечено. */
interface Transaction
{
    /**
     * @template T
     * @param callable(): T $work
     * @return T
     */
    public function run(callable $work): mixed;
}
