<?php

declare(strict_types=1);

namespace App\Application\Persistence;

use App\Shared\Transaction;
use Cycle\Database\DatabaseInterface;
use Override;

final readonly class DbTransaction implements Transaction
{
    public function __construct(private DatabaseInterface $db) {}

    #[Override]
    public function run(callable $work): mixed
    {
        return $this->db->transaction(static fn(): mixed => $work());
    }
}
