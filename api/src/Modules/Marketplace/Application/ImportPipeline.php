<?php

declare(strict_types=1);

namespace App\Modules\Marketplace\Application;

use App\Modules\Catalog\Application\ProductCatalog;
use App\Modules\Sales\Application\ImportSales;
use App\Modules\Sales\Application\SaleData;
use App\Shared\Transaction;

/** Шаги импорта. Каждый можно безопасно повторить, порядок задаёт воркфлоу. */
final readonly class ImportPipeline
{
    public function __construct(
        private Transaction $transaction,
        private ImportJournal $journal,
        private ClientRegistry $clients,
        private ProductCatalog $catalog,
        private ImportSales $importSales,
    ) {}

    public function open(string $marketplace): int
    {
        $this->clients->get($marketplace);

        return $this->journal->open($marketplace);
    }

    /** Загружает и применяет одну страницу. Возвращает true, если есть следующая. */
    public function page(int $runId, string $marketplace, int $page, bool $correction): bool
    {
        $client = $this->clients->get($marketplace);
        $payload = $client->fetch($page, $correction);

        // Сырой ответ сохраняется до разбора: если формат изменился, он останется для анализа
        $this->journal->savePage($runId, $page, $payload);
        $parsed = $client->parse($payload);

        $this->transaction->run(function () use ($runId, $marketplace, $page, $parsed): void {
            if ($this->journal->isPageApplied($runId, $page)) {
                return; // повтор шага после сбоя
            }

            $sales = $this->matchProducts($marketplace, $parsed->sales);
            $this->journal->markPageApplied(
                $runId,
                $page,
                result: ($this->importSales)($sales),
                unmatched: \count($parsed->sales) - \count($sales),
                expected: $parsed->total,
            );
        });

        return $parsed->hasNext;
    }

    public function finish(int $runId): void
    {
        $this->journal->finish($runId);
    }

    public function fail(int $runId, string $error): void
    {
        $this->journal->fail($runId, $error);
    }

    /** @return list<array<string, mixed>> */
    public function runs(): array
    {
        return $this->journal->runs();
    }

    /**
     * @param list<ExternalSale> $external
     * @return list<SaleData> без операций, товар которых неизвестен
     */
    private function matchProducts(string $marketplace, array $external): array
    {
        $sales = [];
        foreach ($external as $sale) {
            $productId = $this->catalog->findByListing($marketplace, $sale->listingId);
            if ($productId !== null) {
                $sales[] = new SaleData(
                    productId: $productId,
                    marketplace: $marketplace,
                    soldOn: $sale->soldOn,
                    quantity: $sale->quantity,
                    unitPrice: $sale->unitPrice,
                    commission: $sale->commission,
                    logistics: $sale->logistics,
                    advertising: $sale->advertising,
                    externalId: $sale->externalId,
                );
            }
        }

        return $sales;
    }
}
