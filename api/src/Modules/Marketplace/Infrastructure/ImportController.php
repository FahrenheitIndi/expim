<?php

declare(strict_types=1);

namespace App\Modules\Marketplace\Infrastructure;

use App\Modules\Catalog\Application\ProductCatalog;
use App\Modules\Marketplace\Application\ImportPipeline;
use App\Modules\Marketplace\Infrastructure\Temporal\ImportWorkflow;
use App\Shared\Input;
use App\Shared\RuleViolation;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Log\LoggerInterface;
use Spiral\Router\Annotation\Route;
use Temporal\Client\WorkflowClientInterface;
use Temporal\Client\WorkflowOptions;
use Temporal\Common\IdReusePolicy;
use Temporal\Exception\Client\WorkflowExecutionAlreadyStartedException;
use Throwable;

final readonly class ImportController
{
    public function __construct(private ImportPipeline $pipeline) {}

    /** @return array<string, mixed> */
    #[Route(route: '/api/imports', name: 'imports.list', methods: ['GET'])]
    public function index(): array
    {
        return ['runs' => $this->pipeline->runs()];
    }

    /** @return array<string, mixed> */
    #[Route(route: '/api/imports', name: 'imports.start', methods: ['POST'])]
    public function start(
        ServerRequestInterface $request,
        ProductCatalog $catalog,
        WorkflowClientInterface $temporal,
        LoggerInterface $logger,
    ): array {
        $body = (array) $request->getParsedBody();
        $marketplace = new Input($body)->oneOf('marketplace', 'Площадка', array_column($catalog->marketplaces(), 'code'));
        $runId = $this->pipeline->open($marketplace);

        try {
            // Один ID на площадку: второй импорт не запустится, пока идёт первый
            $workflow = $temporal->newWorkflowStub(
                ImportWorkflow::class,
                WorkflowOptions::new()
                    ->withWorkflowId("import-{$marketplace}")
                    // По умолчанию SDK не даёт повторить ID после успешного завершения
                    ->withWorkflowIdReusePolicy(IdReusePolicy::AllowDuplicate),
            );
            $temporal->start($workflow, $runId, $marketplace, ($body['correction'] ?? false) === true);
        } catch (WorkflowExecutionAlreadyStartedException) {
            $this->pipeline->fail($runId, 'Предыдущий импорт ещё идёт');
            throw new RuleViolation('Импорт этой площадки уже идёт', 409);
        } catch (Throwable $e) {
            $logger->error($e->getMessage(), ['exception' => $e]);
            $this->pipeline->fail($runId, 'Temporal недоступен');
            throw new RuleViolation('Сервис импорта недоступен, отчёты продолжают работать', 503);
        }

        return ['id' => $runId];
    }
}
