<?php

namespace pascualmg\cohete\ddd\Infrastructure\HttpServer\RequestHandler;
use Cohete\HttpServer\HttpRequestHandler;

use Fig\Http\Message\StatusCodeInterface;
use finfo;
use Cohete\HttpServer\JsonResponse;
use Psr\Container\ContainerInterface;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use React\Http\Message\Response;
use React\Promise\PromiseInterface;
use React\Stream\ReadableResourceStream;
use React\Stream\ThroughStream;

class HtmlController implements HttpRequestHandler, StatusCodeInterface
{
    public function __construct(ContainerInterface $container)
    {
    }

    public function __invoke(
        ServerRequestInterface $request,
        ?array $routeParams
    ): ResponseInterface|PromiseInterface {
        //omg :) nice
        $foo = new ThroughStream(static fn ($id) => $id);

        $requested = $routeParams['params'] ?? '';
        $root = (string) realpath(dirname(__DIR__, 2) . '/webserver/html');
        $filename = str_contains($requested, "\0") ? false : realpath($root . $requested);

        // Solo sale lo que, una vez resueltos los '..' y los enlaces, sigue dentro de la carpeta pública.
        if ($filename === false || !str_starts_with($filename, $root . '/') || !is_file($filename)) {
            return JsonResponse::notFound($requested);
        }
        $html = new ReadableResourceStream(
            fopen(
                $filename,
                'rb'
            )
        );


        $mime = $this->getMimeType($filename);
        // Las paginas HTML no se cachean: son las que llevan el ?v= de los modulos, y si el movil
        // guarda una vieja, sigue pidiendo los JS viejos aunque hayamos desplegado.
        $headers = ['Content-Type' => $mime];
        if (str_starts_with($mime, 'text/html')) {
            $headers['Cache-Control'] = 'no-cache';
        }

        return new Response(
            self::STATUS_OK,
            $headers,
            $html->pipe($foo)
        );
    }

    /**
     * Retrieves the MIME type of a given file.
     *
     * @param string $filename The name of the file to get the MIME type for.
     * @return string The MIME type of the file.
     */
    public function getMimeType($filename): string
    {
        $mimeTypes = [
            'js' => 'application/javascript',
            'css' => 'text/css',
            'html' => 'text/html',
            'json' => 'application/json',
        ];

        $fileExtension = pathinfo($filename, PATHINFO_EXTENSION);

        return $mimeTypes[$fileExtension] ?? (new finfo(FILEINFO_MIME_TYPE))->file($filename);
    }
}
