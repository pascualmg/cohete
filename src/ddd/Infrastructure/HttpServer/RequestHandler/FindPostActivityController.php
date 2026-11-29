<?php

namespace pascualmg\cohete\ddd\Infrastructure\HttpServer\RequestHandler;

use Cohete\HttpServer\HttpRequestHandler;
use Cohete\HttpServer\JsonResponse;
use pascualmg\cohete\ddd\Application\PostActivity\FindPostActivity;
use pascualmg\cohete\ddd\Application\PostActivity\FindPostActivityQuery;
use pascualmg\cohete\ddd\Domain\ReadModel\PostActivity\ActivityOrder;
use pascualmg\cohete\ddd\Domain\ReadModel\PostActivity\PostActivityEntry;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use React\Promise\PromiseInterface;

/**
 * GET /activity?limit=N&order=comments|recent  (lado QUERY de CQRS).
 *
 * Misma forma que /post?limit= ({headline, author, datePublished, url}, la que usa
 * <pm-latest-posts>) más `comments` y `lastActivityAt`. Lee solo de la proyección.
 */
class FindPostActivityController implements HttpRequestHandler
{
    public function __construct(private readonly FindPostActivity $findPostActivity)
    {
    }

    public function __invoke(ServerRequestInterface $request, ?array $routeParams): PromiseInterface | ResponseInterface
    {
        $query = $request->getQueryParams();

        return ($this->findPostActivity)(new FindPostActivityQuery(
            isset($query['limit']) ? (int) $query['limit'] : null,
            ActivityOrder::fromQuery($query['order'] ?? null),
        ))->then(
            static fn (array $entries) => JsonResponse::withPayload(array_map(
                static fn (PostActivityEntry $e): array => [
                    'headline' => $e->headline,
                    'author' => $e->author,
                    'datePublished' => $e->publishedAt->format(\DATE_ATOM),
                    'url' => $e->url,
                    'comments' => $e->comments,
                    'lastActivityAt' => $e->lastActivityAt->format(\DATE_ATOM),
                ],
                $entries
            ))->withHeader('Access-Control-Allow-Origin', '*'),
            static fn (\Throwable $e) => JsonResponse::withError($e)
        );
    }
}
