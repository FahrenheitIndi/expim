<?php

declare(strict_types=1);

namespace App\Application\Http;

use Override;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;
use Spiral\Boot\DirectoriesInterface;
use Spiral\Http\ResponseWrapper;

/** Файлы отдаёт RoadRunner, а любой адрес страницы вне /api открывает интерфейс. */
final readonly class SpaMiddleware implements MiddlewareInterface
{
    public function __construct(
        private ResponseWrapper $response,
        private DirectoriesInterface $dirs,
    ) {}

    #[Override]
    public function process(ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface
    {
        $index = $this->dirs->get('root') . 'public/200.html';
        if ($request->getMethod() !== 'GET' || str_starts_with($request->getUri()->getPath(), '/api/') || !is_file($index)) {
            return $handler->handle($request);
        }

        return $this->response->html((string) file_get_contents($index));
    }
}
