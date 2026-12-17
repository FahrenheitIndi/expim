<?php

declare(strict_types=1);

namespace Migration;

use Cycle\Migrations\Migration;

final class CreateSchema extends Migration
{
    protected const DATABASE = 'default';

    public function up(): void
    {
        $sql = (string) file_get_contents(\dirname(__DIR__) . '/schema.sql');
        // Комментарии убираем, чтобы точка с запятой внутри них не делила запрос
        foreach (explode(';', (string) preg_replace('/--.*$/m', '', $sql)) as $statement) {
            if (trim($statement) !== '') {
                $this->database()->execute($statement);
            }
        }
    }

    public function down(): void
    {
        $this->database()->execute('DROP VIEW IF EXISTS financial_operations');
        $this->database()->execute('DROP TABLE IF EXISTS import_pages, import_runs, fifo_allocations, sale_returns,'
            . ' sale_expenses, sales, receipts, product_listings, marketplaces, products');
    }
}
