<?php

declare(strict_types=1);

namespace App\Modules\Sales\Infrastructure;

use App\Modules\Catalog\Application\ProductCatalog;
use App\Modules\Sales\Application\AddSale;
use App\Modules\Sales\Application\SaleData;
use App\Shared\Input;
use Psr\Http\Message\ServerRequestInterface;
use Spiral\Router\Annotation\Route;

final class SaleController
{
    /** @return array<string, mixed> */
    #[Route(route: '/api/sales', name: 'sales.add', methods: ['POST'])]
    public function add(ServerRequestInterface $request, AddSale $addSale, ProductCatalog $catalog): array
    {
        $input = new Input((array) $request->getParsedBody());

        return ['id' => $addSale(new SaleData(
            productId: $input->int('product_id', 'Товар', 1),
            marketplace: $input->oneOf('marketplace', 'Площадка', array_column($catalog->marketplaces(), 'code')),
            soldOn: $input->date('sold_on', 'Дата'),
            quantity: $input->int('quantity', 'Количество', 1),
            unitPrice: $input->int('unit_price', 'Цена'),
            commission: $input->int('commission', 'Комиссия'),
            logistics: $input->int('logistics', 'Логистика'),
            advertising: $input->int('advertising', 'Реклама'),
        ))];
    }
}
