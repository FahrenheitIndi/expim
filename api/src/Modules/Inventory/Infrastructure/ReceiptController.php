<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Infrastructure;

use App\Modules\Inventory\Application\AddReceipt;
use App\Shared\Input;
use Psr\Http\Message\ServerRequestInterface;
use Spiral\Router\Annotation\Route;

final class ReceiptController
{
    /** @return array<string, mixed> */
    #[Route(route: '/api/receipts', name: 'receipts.add', methods: ['POST'])]
    public function add(ServerRequestInterface $request, AddReceipt $addReceipt): array
    {
        $input = new Input((array) $request->getParsedBody());

        return ['id' => $addReceipt(
            productId: $input->int('product_id', 'Товар', 1),
            receivedOn: $input->date('received_on', 'Дата'),
            quantity: $input->int('quantity', 'Количество', 1),
            unitCost: $input->int('unit_cost', 'Цена закупки'),
        )];
    }
}
