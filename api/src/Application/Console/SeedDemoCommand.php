<?php

declare(strict_types=1);

namespace App\Application\Console;

use App\Application\DemoData;
use Spiral\Console\Attribute\AsCommand;
use Spiral\Console\Attribute\Option;
use Spiral\Console\Command;

#[AsCommand(name: 'demo:seed', description: 'Загрузить данные тестового задания')]
final class SeedDemoCommand extends Command
{
    #[Option(description: 'Удалить все данные и загрузить заново')]
    private bool $reset = false;

    public function __invoke(DemoData $demo): int
    {
        if ($this->reset) {
            $demo->reset();
        }
        $this->writeln($demo->load() ? 'Тестовые данные загружены' : 'Данные уже есть, загрузка пропущена');

        return self::SUCCESS;
    }
}
