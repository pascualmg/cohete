<?php

namespace pascualmg\cohete\ddd\Infrastructure\HttpServer\RequestHandler;
use Cohete\HttpServer\HttpRequestHandler;

use pascualmg\cohete\ddd\Application\Post\FindAllPosts;
use pascualmg\cohete\ddd\Application\Post\FindAllPostsQuery;
use Cohete\HttpServer\JsonResponse;
use pascualmg\cohete\ddd\Domain\Entity\Author\ValueObject\AuthorSlug;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use React\Promise\PromiseInterface;

class FindAllPostsController implements HttpRequestHandler
{
    public function __construct(
        private readonly FindAllPosts $findAllPosts
    ) {
    }

    public function __invoke(ServerRequestInterface $request, ?array $routeParams): PromiseInterface | ResponseInterface
    {
        $query = $request->getQueryParams();

        return ($this->findAllPosts)(
            new FindAllPostsQuery()
        )->then(
            onFulfilled: static fn (array $posts) => isset($query['limit']) || isset($query['author'])
                ? JsonResponse::withPayload(self::summary($posts, $query))->withHeader('Access-Control-Allow-Origin', '*')
                : JsonResponse::withPayload($posts),
            onRejected: static fn (\Throwable $e) => JsonResponse::withError($e)
        );
    }

    /**
     * Vista ligera para widgets (<ce-latest-posts>): /post?limit=5&author=pascual
     * Solo titular, autor, fecha y URL, de más nuevo a más viejo. Sin cuerpo: el listado
     * completo pesa megas y un widget no lo necesita.
     *
     * @param array<mixed> $posts
     * @param array<string, mixed> $query
     * @return list<array{headline: string, author: string, datePublished: string, slug: string, url: string}>
     */
    private static function summary(array $posts, array $query): array
    {
        $limit = max(1, min(50, (int) ($query['limit'] ?? 10)));
        $author = isset($query['author']) ? mb_strtolower((string) $query['author']) : null;

        $rows = array_map(static function (mixed $post): array {
            /** @var array<string, string> $p */
            $p = json_decode((string) json_encode($post), true);
            $authorSlug = (string) AuthorSlug::from($p["author"] ?? "anon");
            return [
                'headline' => $p['headline'] ?? '',
                'author' => $p['author'] ?? '',
                'datePublished' => $p['datePublished'] ?? '',
                'slug' => $p['slug'] ?? '',
                'url' => "https://pascualmg.dev/blog/{$authorSlug}/" . ($p['slug'] ?? ''),
            ];
        }, $posts);

        if ($author !== null) {
            $rows = array_filter($rows, static fn (array $r): bool => mb_strtolower($r['author']) === $author);
        }
        usort($rows, static fn (array $a, array $b): int => strcmp($b['datePublished'], $a['datePublished']));

        return array_slice($rows, 0, $limit);
    }
}
