<?php

namespace pascualmg\cohete\ddd\Infrastructure\HttpServer\RequestHandler;

use Cohete\HttpServer\HttpRequestHandler;
use Cohete\HttpServer\JsonResponse;
use pascualmg\cohete\ddd\Domain\Entity\Post\Post;
use pascualmg\cohete\ddd\Domain\Entity\Post\ValueObject\PostId;
use pascualmg\cohete\ddd\Domain\Entity\PostRepository;
use pascualmg\cohete\ddd\Domain\Entity\PostsConVistas;
use pascualmg\cohete\ddd\Domain\Service\HtmlSanitizer;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use React\Promise\PromiseInterface;

/**
 * POST /post/{id}/ver — gasta una vista y entrega el texto. Es POST a propósito: la vista previa de un chat
 * o un buscador solo hacen GET y no la gastan.
 */
class VerPostController implements HttpRequestHandler
{
    public function __construct(
        private readonly PostRepository $posts,
        private readonly PostsConVistas $vistas,
    ) {
    }

    public function __invoke(ServerRequestInterface $request, ?array $routeParams): ResponseInterface|PromiseInterface
    {
        try {
            $id = PostId::from($routeParams['id'] ?? '');
        } catch (\InvalidArgumentException) {
            return self::responde(404, ['error' => 'Post not found']);
        }

        return $this->posts->findById($id)->then(function (?Post $post): ResponseInterface|PromiseInterface {
            if ($post === null) {
                return self::responde(404, ['error' => 'Post not found']);
            }
            if ($post->autodestruido) {
                return self::gastado();
            }
            if (!$post->sellado) {
                return self::responde(400, ['error' => 'This post has no view limit']);
            }

            return $this->vistas->gastarVista($post->id)->then(
                fn (?Post $abierto): ResponseInterface => $abierto === null ? self::gastado() : self::responde(200, [
                    'html' => HtmlSanitizer::sanitize((string)$abierto->articleBody),
                    'quedan' => max(0, $abierto->vistas() - $abierto->vistasGastadas),
                ])
            );
        });
    }

    private static function gastado(): ResponseInterface
    {
        return self::responde(410, ['error' => 'No views left']);
    }

    private static function responde(int $estado, array $datos): ResponseInterface
    {
        return JsonResponse::create($estado, $datos)->withHeader('Cache-Control', 'no-store');
    }
}
