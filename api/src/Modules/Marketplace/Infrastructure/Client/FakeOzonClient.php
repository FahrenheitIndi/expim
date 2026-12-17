<?php

declare(strict_types=1);

namespace App\Modules\Marketplace\Infrastructure\Client;

use App\Modules\Marketplace\Application\ExternalSale;
use App\Modules\Marketplace\Application\MarketplaceClient;
use App\Modules\Marketplace\Application\SalesPage;
use Override;

/** Упрощённый формат Ozon: отправления с вложенными товарами, суммы строками. */
final readonly class FakeOzonClient implements MarketplaceClient
{
    public function __construct(private Fixtures $fixtures) {}

    #[Override]
    public function fetch(int $page, bool $correction): string
    {
        return $this->fixtures->read("ozon-{$page}", $correction);
    }

    #[Override]
    public function parse(string $payload): SalesPage
    {
        $result = json_decode($payload, true, flags: JSON_THROW_ON_ERROR)['result'];
        $sales = [];
        foreach ($result['postings'] as $posting) {
            foreach ($posting['products'] as $product) {
                $sales[] = new ExternalSale(
                    // В одном отправлении бывает несколько товаров
                    externalId: "{$posting['posting_number']}:{$product['offer_id']}",
                    listingId: $product['offer_id'],
                    soldOn: substr($posting['in_process_at'], 0, 10),
                    quantity: $product['quantity'],
                    unitPrice: self::kopecks($product['price']),
                    commission: self::kopecks($product['commission_amount']),
                    logistics: self::kopecks($product['delivery_amount']),
                    advertising: self::kopecks($product['promotion_amount']),
                );
            }
        }

        return new SalesPage($sales, $result['total'], $result['has_next']);
    }

    private static function kopecks(string $rubles): int
    {
        return (int) round((float) $rubles * 100);
    }
}
