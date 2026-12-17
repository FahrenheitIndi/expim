<?php

declare(strict_types=1);

namespace App\Modules\Marketplace;

use App\Modules\Marketplace\Application\ClientRegistry;
use App\Modules\Marketplace\Application\ImportJournal;
use App\Modules\Marketplace\Infrastructure\Client\FakeOzonClient;
use App\Modules\Marketplace\Infrastructure\Client\FakeWbClient;
use App\Modules\Marketplace\Infrastructure\Client\Fixtures;
use App\Modules\Marketplace\Infrastructure\DbImportJournal;
use Spiral\Boot\Bootloader\Bootloader;
use Spiral\Boot\DirectoriesInterface;

final class MarketplaceBootloader extends Bootloader
{
    protected const SINGLETONS = [
        ClientRegistry::class => [self::class, 'clients'],
        ImportJournal::class => DbImportJournal::class,
    ];

    protected function clients(DirectoriesInterface $dirs): ClientRegistry
    {
        $fixtures = new Fixtures($dirs->get('root') . 'fixtures');

        return new ClientRegistry(['ozon' => new FakeOzonClient($fixtures), 'wb' => new FakeWbClient($fixtures)]);
    }
}
