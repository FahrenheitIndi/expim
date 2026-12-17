<?php

declare(strict_types=1);

namespace App\Modules\Sales\Infrastructure;

use App\Modules\Inventory\Application\IssueSource;
use App\Modules\Inventory\Domain\Issue;
use Cycle\Database\DatabaseInterface;
use Override;

final readonly class SaleIssueSource implements IssueSource
{
    public function __construct(private DatabaseInterface $db) {}

    #[Override]
    public function issues(int $productId): array
    {
        return array_map(
            static fn(array $r): Issue => new Issue((int) $r['id'], $r['sold_on'], (int) $r['quantity']),
            $this->db->query('SELECT id, sold_on, quantity FROM sales WHERE product_id = ?', [$productId])->fetchAll(),
        );
    }
}
