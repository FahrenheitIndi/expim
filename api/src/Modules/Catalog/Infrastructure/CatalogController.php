<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Infrastructure;

use App\Modules\Catalog\Application\ProductCatalog;
use Spiral\Router\Annotation\Route;

final readonly class CatalogController
{
    public function __construct(private ProductCatalog $catalog) {}

    /** @return array<string, mixed> */
    #[Route(route: '/api/catalog', name: 'catalog', methods: ['GET'])]
    public function index(): array
    {
        return ['products' => $this->catalog->products(), 'marketplaces' => $this->catalog->marketplaces()];
    }
}
