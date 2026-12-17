<?php

declare(strict_types=1);

namespace App\Modules\Marketplace\Infrastructure\Client;

use RuntimeException;

/** Имитация сети: ответы площадок лежат в файлах. */
final readonly class Fixtures
{
    public function __construct(private string $directory) {}

    public function read(string $name, bool $correction): string
    {
        $file = "{$this->directory}/correction/{$name}.json";
        if (!$correction || !is_file($file)) {
            $file = "{$this->directory}/regular/{$name}.json";
        }

        return is_file($file) ? (string) file_get_contents($file) : throw new RuntimeException("Нет ответа API: {$name}");
    }
}
