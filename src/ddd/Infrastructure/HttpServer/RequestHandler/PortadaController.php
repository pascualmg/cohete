<?php

namespace pascualmg\cohete\ddd\Infrastructure\HttpServer\RequestHandler;

use Cohete\HttpServer\HttpRequestHandler;
use Cohete\HttpServer\JsonResponse;
use Fig\Http\Message\StatusCodeInterface;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use React\Http\Message\Response;
use React\Promise\PromiseInterface;

/**
 * GET / — el portfolio, sin redirigir. Es el mismo fichero que /html/pascualmgPorfolio.html, la dirección de siempre.
 *
 * Ninguna de las dos puede redirigir a la otra: la raíz respondía un 301 y los navegadores lo recuerdan.
 */
class PortadaController implements HttpRequestHandler, StatusCodeInterface
{
    public function __invoke(
        ServerRequestInterface $request,
        ?array $routeParams
    ): ResponseInterface|PromiseInterface {
        $file = dirname(__DIR__, 2) . '/webserver/html/pascualmgPorfolio.html';

        if (!file_exists($file)) {
            return JsonResponse::notFound($file);
        }

        return new Response(
            self::STATUS_OK,
            ['Content-Type' => 'text/html; charset=utf-8', 'Cache-Control' => 'no-cache'],
            (string) file_get_contents($file)
        );
    }
}
