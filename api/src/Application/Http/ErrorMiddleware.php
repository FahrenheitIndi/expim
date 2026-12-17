<?php

declare(strict_types=1);

namespace App\Application\Http;

use App\Shared\RuleViolation;
use Override;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;
use Psr\Log\LoggerInterface;
use Spiral\Http\Exception\ClientException;
use Spiral\Http\ResponseWrapper;
use Spiral\Router\Exception\UndefinedRouteException;
use Throwable;

final readonly class ErrorMiddleware implements MiddlewareInterface
{
    public function __construct(
        private ResponseWrapper $response,
        private LoggerInterface $logger,
    ) {}

    #[Override]
    public function process(ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface
    {
        try {
            return $handler->handle($request);
        } catch (RuleViolation $e) {
            return $this->response->json(['error' => $e->getMessage()], $e->status);
        } catch (UndefinedRouteException) {
            return $this->response->json(['error' => 'Адрес не найден'], 404);
        } catch (ClientException $e) {
            return $this->response->json(['error' => 'Запрос не распознан'], $e->getCode() ?: 400);
        } catch (Throwable $e) {
            $this->logger->error($e->getMessage(), ['exception' => $e]);

            return $this->response->json(['error' => 'Внутренняя ошибка, подробности в журнале'], 500);
        }
    }
}
