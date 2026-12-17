<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Modules\Inventory\Domain\Allocation;
use App\Modules\Inventory\Domain\Batch;
use App\Modules\Inventory\Domain\FifoAllocator;
use App\Modules\Inventory\Domain\Issue;
use PHPUnit\Framework\TestCase;

final class FifoAllocatorTest extends TestCase
{
    public function testSaleIsSplitBetweenBatchesInOrderOfReceipt(): void
    {
        $result = FifoAllocator::allocate(
            [new Batch(2, '2026-12-03', 3, 1000), new Batch(1, '2026-12-01', 1, 800)],
            [new Issue(10, '2026-12-05', 2), new Issue(11, '2026-12-06', 1)],
        );

        self::assertEquals([
            new Allocation(10, 1, 1, 800),
            new Allocation(10, 2, 1, 1000),
            new Allocation(11, 2, 1, 1000),
        ], $result->allocations);
        self::assertSame(0, $result->shortage);
    }

    public function testFutureBatchDoesNotCoverPastSale(): void
    {
        $result = FifoAllocator::allocate([new Batch(1, '2026-12-10', 5, 800)], [new Issue(10, '2026-12-05', 2)]);

        self::assertSame([], $result->allocations);
        self::assertSame(2, $result->shortage);
    }

    public function testBatchReceivedOnTheDayOfSaleIsAvailable(): void
    {
        $result = FifoAllocator::allocate([new Batch(1, '2026-12-05', 2, 800)], [new Issue(10, '2026-12-05', 2)]);

        self::assertSame(0, $result->shortage);
    }
}
