<?php

declare(strict_types=1);

namespace App\Modules\Marketplace\Infrastructure\Temporal;

use App\Modules\Marketplace\Application\ImportPipeline;
use Temporal\Activity\ActivityInterface;
use Temporal\Activity\ActivityMethod;

#[ActivityInterface(prefix: 'Import.')]
final class ImportActivity
{
    public function __construct(private readonly ImportPipeline $pipeline) {}

    #[ActivityMethod]
    public function page(int $runId, string $marketplace, int $page, bool $correction): bool
    {
        return $this->pipeline->page($runId, $marketplace, $page, $correction);
    }

    #[ActivityMethod]
    public function finish(int $runId): void
    {
        $this->pipeline->finish($runId);
    }

    #[ActivityMethod]
    public function fail(int $runId, string $error): void
    {
        $this->pipeline->fail($runId, $error);
    }
}
