<?php

namespace pascualmg\cohete\ddd\Infrastructure\ReadModel\PostActivity;

use DateTimeImmutable;
use pascualmg\cohete\ddd\Domain\ReadModel\PostActivity\ActivityOrder;
use pascualmg\cohete\ddd\Domain\ReadModel\PostActivity\PostActivityEntry;
use pascualmg\cohete\ddd\Domain\ReadModel\PostActivity\PostActivityReadModel;
use React\Mysql\MysqlClient;
use React\Mysql\MysqlResult;
use React\Promise\PromiseInterface;

/**
 * Read model "actividad del blog" sobre MySQL async: LADO DE LECTURA de CQRS.
 *
 * Tabla post_activity: una fila por post con todo lo que hace falta para pintar el widget
 * (titular, url, nº de comentarios, última actividad). Sin joins ni agregados al leer.
 * No tiene claves foráneas a post/comment a propósito: es una copia desacoplada que se mantiene
 * por eventos y se puede tirar y reconstruir. Se autocrea al primer uso (y hay migración Phinx).
 */
final class MysqlPostActivityReadModel implements PostActivityReadModel
{
    private const SCHEMA = 'CREATE TABLE IF NOT EXISTS post_activity (
        post_id CHAR(36) NOT NULL PRIMARY KEY,
        headline VARCHAR(255) NOT NULL,
        author VARCHAR(255) NOT NULL,
        slug VARCHAR(255) NOT NULL,
        url VARCHAR(600) NOT NULL,
        comments INT NOT NULL DEFAULT 0,
        last_activity_at DATETIME NOT NULL,
        published_at DATETIME NOT NULL,
        INDEX idx_post_activity_comments (comments, last_activity_at),
        INDEX idx_post_activity_last_activity (last_activity_at)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci';

    private const FORMAT = 'Y-m-d H:i:s';
    private const CHUNK = 100;

    private ?PromiseInterface $ready = null;

    public function __construct(private readonly MysqlClient $mysqlClient)
    {
    }

    private function ready(): PromiseInterface
    {
        return $this->ready ??= $this->mysqlClient->query(self::SCHEMA)->then(null, function (\Throwable $e) {
            $this->ready = null;   // que lo reintente la próxima vez
            throw $e;
        });
    }

    public function upsertPost(PostActivityEntry $entry): PromiseInterface
    {
        // ON DUPLICATE KEY: repetir el evento no duplica ni resetea comentarios.
        return $this->ready()->then(fn () => $this->mysqlClient->query(
            'INSERT INTO post_activity (post_id, headline, author, slug, url, comments, last_activity_at, published_at)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?)
             ON DUPLICATE KEY UPDATE headline = VALUES(headline), author = VALUES(author),
                                     slug = VALUES(slug), url = VALUES(url), published_at = VALUES(published_at)',
            [
                $entry->postId, $entry->headline, $entry->author, $entry->slug, $entry->url,
                $entry->comments, $entry->lastActivityAt->format(self::FORMAT), $entry->publishedAt->format(self::FORMAT),
            ]
        ))->then(fn () => null);
    }

    public function removePost(string $postId): PromiseInterface
    {
        return $this->ready()->then(
            fn () => $this->mysqlClient->query('DELETE FROM post_activity WHERE post_id = ?', [$postId])
        )->then(fn () => null);
    }

    public function registerComment(string $postId, DateTimeImmutable $at): PromiseInterface
    {
        return $this->ready()->then(fn () => $this->mysqlClient->query(
            'UPDATE post_activity SET comments = comments + 1, last_activity_at = ? WHERE post_id = ?',
            [$at->format(self::FORMAT), $postId]
        ))->then(fn () => null);
    }

    public function replaceAll(array $entries): PromiseInterface
    {
        $p = $this->ready()->then(fn () => $this->mysqlClient->query('DELETE FROM post_activity'));
        foreach (array_chunk($entries, self::CHUNK) as $chunk) {
            $p = $p->then(fn () => $this->mysqlClient->query(
                'INSERT INTO post_activity (post_id, headline, author, slug, url, comments, last_activity_at, published_at) VALUES '
                . implode(',', array_fill(0, count($chunk), '(?, ?, ?, ?, ?, ?, ?, ?)')),
                array_merge(...array_map(static fn (PostActivityEntry $e): array => [
                    $e->postId, $e->headline, $e->author, $e->slug, $e->url,
                    $e->comments, $e->lastActivityAt->format(self::FORMAT), $e->publishedAt->format(self::FORMAT),
                ], $chunk))
            ));
        }
        return $p->then(fn () => null);
    }

    public function isEmpty(): PromiseInterface
    {
        return $this->ready()->then(fn () => $this->mysqlClient->query('SELECT 1 FROM post_activity LIMIT 1'))
            ->then(fn (MysqlResult $r): bool => $r->resultRows === []);
    }

    public function top(int $limit, ActivityOrder $order): PromiseInterface
    {
        $limit = max(1, min(50, $limit));
        $orderBy = match ($order) {
            ActivityOrder::Comments => 'comments DESC, last_activity_at DESC',
            ActivityOrder::Recent => 'last_activity_at DESC, comments DESC',
        };

        return $this->ready()->then(fn () => $this->mysqlClient->query(
            "SELECT * FROM post_activity ORDER BY {$orderBy} LIMIT {$limit}"
        ))->then(fn (MysqlResult $r): array => array_map(
            static fn (array $row) => new PostActivityEntry(
                $row['post_id'],
                $row['headline'],
                $row['author'],
                $row['slug'],
                $row['url'],
                (int) $row['comments'],
                new DateTimeImmutable($row['last_activity_at']),
                new DateTimeImmutable($row['published_at']),
            ),
            $r->resultRows
        ));
    }
}
