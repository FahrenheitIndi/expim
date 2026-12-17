<?php

declare(strict_types=1);

namespace App\Modules\Marketplace\Infrastructure\Temporal;

use Generator;
use Temporal\Activity\ActivityOptions;
use Temporal\Common\RetryOptions;
use Temporal\Exception\Failure\ActivityFailure;
use Temporal\Workflow;
use Temporal\Workflow\WorkflowInterface;
use Temporal\Workflow\WorkflowMethod;

#[WorkflowInterface]
final class ImportWorkflow
{
    #[WorkflowMethod(name: 'MarketplaceImport')]
    public function run(int $runId, string $marketplace, bool $correction): Generator
    {
        $activity = Workflow::newActivityStub(ImportActivity::class, ActivityOptions::new()
            ->withStartToCloseTimeout(60)
            ->withRetryOptions(RetryOptions::new()->withInitialInterval(1)->withMaximumAttempts(5)));

        try {
            $page = 1;
            while (yield $activity->page($runId, $marketplace, $page, $correction)) {
                $page++;
            }
            yield $activity->finish($runId);
        } catch (ActivityFailure $e) {
            yield $activity->fail($runId, $e->getPrevious()?->getMessage() ?? $e->getMessage());
            throw $e;
        }
    }
}
