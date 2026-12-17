<?php

declare(strict_types=1);

namespace App\Modules\Marketplace\Infrastructure\Client;

use App\Modules\Marketplace\Application\ExternalSale;
use App\Modules\Marketplace\Application\MarketplaceClient;
use App\Modules\Marketplace\Application\SalesPage;
use Override;

/** Упрощённый формат Wildberries: плоский список, суммы числами. */
final readonly class FakeWbClient implements MarketplaceClient
{
    public function __construct(private Fixtures $fixtures) {}

    #[Override]
    public function fetch(int $page, bool $correction): string
    {
        return $this->fixtures->read("wb-{$page}", $correction);
    }

    #[Override]
    public function parse(string $payload): SalesPage
    {
        $response = json_decode($payload, true, flags: JSON_THROW_ON_ERROR);

        return new SalesPage(
            array_map(static fn(array $row): ExternalSale => new ExternalSale(
                externalId: $row['srid'],
                listingId: (string) $row['nmId'],
                soldOn: $row['saleDt'],
                quantity: $row['quantity'],
                unitPrice: (int) round($row['retailPrice'] * 100),
                commission: (int) round($row['commissionRub'] * 100),
                logistics: (int) round($row['deliveryRub'] * 100),
                advertising: (int) round($row['advertRub'] * 100),
            ), $response['data']),
            $response['total'],
            $response['next'] !== null,
        );
    }
}
