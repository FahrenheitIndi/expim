<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Infrastructure;

use App\Modules\Catalog\Application\ProductCatalog;
use App\Shared\RuleViolation;
use Cycle\Database\DatabaseInterface;
use Override;

final readonly class DbProductCatalog implements ProductCatalog
{
    public function __construct(private DatabaseInterface $db) {}

    #[Override]
    public function products(): array
    {
        return $this->db->query('SELECT id, sku, name FROM products ORDER BY name')->fetchAll();
    }

    #[Override]
    public function marketplaces(): array
    {
        return $this->db->query('SELECT code, name FROM marketplaces ORDER BY name')->fetchAll();
    }

    #[Override]
    public function lock(int $productId): void
    {
        if ($this->db->query('SELECT id FROM products WHERE id = ? FOR UPDATE', [$productId])->fetch() === false) {
            throw new RuleViolation('Товар не найден');
        }
    }

    #[Override]
    public function findByListing(string $marketplace, string $externalId): ?int
    {
        $id = $this->db->query(
            'SELECT product_id FROM product_listings WHERE marketplace = ? AND external_id = ?',
            [$marketplace, $externalId],
        )->fetchColumn();

        return $id === false ? null : (int) $id;
    }
}
