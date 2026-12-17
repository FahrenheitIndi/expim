<?php

declare(strict_types=1);

namespace App\Modules\Analytics\Infrastructure;

use App\Modules\Analytics\Application\Period;
use App\Shared\Input;
use Psr\Http\Message\ServerRequestInterface;
use Spiral\Router\Annotation\Route;

final readonly class AnalyticsController
{
    public function __construct(private Reports $reports) {}

    /** @return array<string, mixed> */
    #[Route(route: '/api/overview', name: 'overview', methods: ['GET'])]
    public function overview(ServerRequestInterface $request): array
    {
        $period = Period::fromInput(new Input($request->getQueryParams()));
        $stock = $this->reports->stock($period);

        return $this->reports->profit($period) + ['stock' => ['quantity' => $stock['quantity'], 'cost' => $stock['cost']]];
    }

    /** @return array<string, mixed> */
    #[Route(route: '/api/operations', name: 'operations', methods: ['GET'])]
    public function operations(ServerRequestInterface $request): array
    {
        $input = new Input($request->getQueryParams());
        $rows = $this->reports->operations(
            Period::fromInput($input),
            $input->oneOf('metric', 'Показатель', array_keys(Reports::METRICS)),
            $input->optionalInt('product_id', 'Товар'),
            $input->optionalString('marketplace'),
        );

        return ['rows' => $rows, 'total' => array_sum(array_column($rows, 'amount'))];
    }

    /** @return array<string, mixed> */
    #[Route(route: '/api/journal', name: 'journal', methods: ['GET'])]
    public function journal(ServerRequestInterface $request): array
    {
        $period = Period::fromInput(new Input($request->getQueryParams()));

        return ['sales' => $this->reports->sales($period), 'receipts' => $this->reports->receipts($period)];
    }

    /** @return array<string, mixed> */
    #[Route(route: '/api/stock', name: 'stock', methods: ['GET'])]
    public function stock(ServerRequestInterface $request): array
    {
        return $this->reports->stock(Period::fromInput(new Input($request->getQueryParams())));
    }
}
