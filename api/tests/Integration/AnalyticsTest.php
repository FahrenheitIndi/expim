<?php

declare(strict_types=1);

namespace Tests\Integration;

use App\Application\DemoData;
use App\Application\Kernel;
use App\Modules\Analytics\Application\Period;
use App\Modules\Analytics\Infrastructure\Reports;
use App\Modules\Inventory\Application\AddReceipt;
use App\Modules\Marketplace\Application\ImportPipeline;
use App\Modules\Sales\Application\AddSale;
use App\Modules\Sales\Application\InsufficientStock;
use App\Modules\Sales\Application\SaleData;
use Cycle\Database\DatabaseInterface;
use PHPUnit\Framework\TestCase;
use Psr\Container\ContainerInterface;

/** Проверяет расчёты вместе с настоящими SQL-отчётами на отдельной базе expim_test. */
final class AnalyticsTest extends TestCase
{
    private const int A = 1;
    private const int B = 2;

    private static ContainerInterface $app;

    public static function setUpBeforeClass(): void
    {
        if (!str_ends_with((string) getenv('DB_DATABASE'), '_test')) {
            self::fail('Тесты очищают базу, запускайте их только на базе *_test');
        }
        $root = \dirname(__DIR__, 2);
        $kernel = Kernel::create(['root' => $root, 'app' => "{$root}/src", 'config' => "{$root}/config"], handleErrors: false)->run();
        self::$app = (fn(): ContainerInterface => $this->container)->call($kernel);
    }

    protected function setUp(): void
    {
        $this->get(DemoData::class)->reset();
        $this->get(DemoData::class)->load();
    }

    public function testFiguresOfTheAssignment(): void
    {
        $report = $this->reports()->profit(new Period());

        $this->assertFigures(['revenue' => 6900_00, 'cogs' => 4000_00, 'expenses' => 1290_00, 'profit' => 1610_00, 'margin' => 23.3], $report['total']);
        $products = array_column($report['products'], null, 'product_id');
        $this->assertFigures(['revenue' => 4500_00, 'cogs' => 2800_00, 'expenses' => 850_00, 'profit' => 850_00], $products[self::A]);
        $this->assertFigures(['revenue' => 2400_00, 'cogs' => 1200_00, 'expenses' => 440_00, 'profit' => 760_00], $products[self::B]);
        self::assertSame(2800_00, $this->reports()->stock(new Period())['cost']);
    }

    public function testDetailsAddUpToEveryFigure(): void
    {
        $total = $this->reports()->profit(new Period())['total'];

        foreach (array_keys(Reports::METRICS) as $metric) {
            $sum = array_sum(array_column($this->reports()->operations(new Period(), $metric), 'amount'));
            self::assertSame($total[$metric], \in_array($metric, ['revenue', 'profit'], true) ? $sum : -$sum, $metric);
        }
    }

    public function testPeriodKeepsFifoOfTheWholeHistory(): void
    {
        // В периоде только продажа WB, но первая партия уже ушла в продажу 05.12
        $this->assertFigures(['revenue' => 1500_00, 'cogs' => 1000_00, 'profit' => 200_00], $this->reports()->profit(new Period('2026-12-06', '2026-12-06'))['total']);
        // Остаток на 05.12: две штуки А по 1000 и пять Б по 600
        self::assertSame(5000_00, $this->reports()->stock(new Period(to: '2026-12-05'))['cost']);
    }

    public function testBackdatedReceiptChangesCostOfLaterSales(): void
    {
        $this->get(AddReceipt::class)(self::A, '2026-12-02', 1, 900_00);

        // Продажа 05.12 теперь списана из партий 800 и 900, а не 800 и 1000
        self::assertSame(3900_00, $this->reports()->profit(new Period())['total']['cogs']);
        self::assertSame(3800_00, $this->reports()->stock(new Period())['cost']);
    }

    public function testSaleAboveStockIsRejectedAndLeavesNoTrace(): void
    {
        $before = $this->reports()->profit(new Period());

        try {
            // Задним числом: на 04.12 товар есть, но его не хватит более поздним продажам
            $this->get(AddSale::class)(new SaleData(self::A, 'ozon', '2026-12-04', 2, 1500_00, 0, 0, 0));
            self::fail('Продажа сверх остатка принята');
        } catch (InsufficientStock) {
            self::assertEquals($before, $this->reports()->profit(new Period()));
        }
    }

    public function testRepeatedImportChangesNothingAndCorrectionUpdates(): void
    {
        self::assertSame(['created' => 1, 'updated' => 0, 'unchanged' => 2], $this->import(false));
        $total = $this->reports()->profit(new Period())['total'];

        self::assertSame(['created' => 0, 'updated' => 0, 'unchanged' => 3], $this->import(false));
        self::assertEquals($total, $this->reports()->profit(new Period())['total']);

        // Площадка задним числом подняла логистику операции от 05.12 на 80 рублей
        self::assertSame(['created' => 0, 'updated' => 1, 'unchanged' => 2], $this->import(true));
        self::assertSame($total['profit'] - 80_00, $this->reports()->profit(new Period())['total']['profit']);
    }

    public function testRepeatedStepAfterFailureDoesNotApplyPageTwice(): void
    {
        $pipeline = $this->get(ImportPipeline::class);
        $run = $pipeline->open('ozon');
        $pipeline->page($run, 'ozon', 1, false);
        $pipeline->page($run, 'ozon', 2, false);
        // Temporal повторяет шаг, если не получил ответ, хотя страница уже записана
        $pipeline->page($run, 'ozon', 2, false);
        $pipeline->finish($run);

        $result = $pipeline->runs()[0];
        self::assertSame(['completed', 1, 2], [$result['status'], $result['created'], $result['unchanged']]);
    }

    public function testSaleOfUnknownProductIsCountedAndMarksImportIncomplete(): void
    {
        $this->get(DatabaseInterface::class)->execute("DELETE FROM product_listings WHERE external_id = 'OZ-B-200'");

        $pipeline = $this->get(ImportPipeline::class);
        $run = $pipeline->open('ozon');
        for ($page = 1; $pipeline->page($run, 'ozon', $page, false); $page++);
        $pipeline->finish($run);

        $result = $pipeline->runs()[0];
        self::assertSame(['incomplete', 2, 1], [$result['status'], $result['unmatched'], $result['unchanged']]);
    }

    /** @return array{created: int, updated: int, unchanged: int} */
    private function import(bool $correction): array
    {
        $pipeline = $this->get(ImportPipeline::class);
        $run = $pipeline->open('ozon');
        for ($page = 1; $pipeline->page($run, 'ozon', $page, $correction); $page++);
        $pipeline->finish($run);

        $result = $pipeline->runs()[0];
        self::assertSame('completed', $result['status']);

        return ['created' => $result['created'], 'updated' => $result['updated'], 'unchanged' => $result['unchanged']];
    }

    /**
     * @param array<string, int|float> $expected
     * @param array<string, mixed> $actual
     */
    private function assertFigures(array $expected, array $actual): void
    {
        self::assertEquals($expected, array_intersect_key($actual, $expected));
    }

    private function reports(): Reports
    {
        return $this->get(Reports::class);
    }

    /**
     * @template T of object
     * @param class-string<T> $class
     * @return T
     */
    private function get(string $class): object
    {
        return self::$app->get($class);
    }
}
