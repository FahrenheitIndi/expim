<?php

declare(strict_types=1);

namespace App\Modules\Marketplace\Application;

use App\Shared\RuleViolation;

final readonly class ClientRegistry
{
    /** @param array<string, MarketplaceClient> $clients код площадки => адаптер */
    public function __construct(private array $clients) {}

    public function get(string $marketplace): MarketplaceClient
    {
        return $this->clients[$marketplace] ?? throw new RuleViolation('Для площадки нет адаптера');
    }
}
