<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Domain;

/**
 * Списывает продажи из партий в порядке поступления (FIFO).
 * Чистая функция: не знает о базе и всегда считает историю товара целиком.
 */
final class FifoAllocator
{
    /**
     * @param list<Batch> $batches
     * @param list<Issue> $issues
     */
    public static function allocate(array $batches, array $issues): FifoResult
    {
        usort($batches, static fn(Batch $a, Batch $b): int => [$a->receivedOn, $a->receiptId] <=> [$b->receivedOn, $b->receiptId]);
        usort($issues, static fn(Issue $a, Issue $b): int => [$a->issuedOn, $a->saleId] <=> [$b->issuedOn, $b->saleId]);

        $allocations = [];
        $shortage = 0;
        $current = 0;
        $left = $batches === [] ? 0 : $batches[0]->quantity;

        foreach ($issues as $issue) {
            $need = $issue->quantity;

            while ($need > 0 && isset($batches[$current])) {
                $batch = $batches[$current];
                // Будущая партия не может закрыть прошлую продажу. В один день поступление идёт раньше.
                if ($batch->receivedOn > $issue->issuedOn) {
                    break;
                }

                $taken = min($need, $left);
                $allocations[] = new Allocation($issue->saleId, $batch->receiptId, $taken, $batch->unitCost);
                $need -= $taken;
                $left -= $taken;

                if ($left === 0) {
                    $current++;
                    $left = isset($batches[$current]) ? $batches[$current]->quantity : 0;
                }
            }

            $shortage += $need;
        }

        return new FifoResult($allocations, $shortage);
    }
}
