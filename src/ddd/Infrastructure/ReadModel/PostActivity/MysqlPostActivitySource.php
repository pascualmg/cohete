<?php

namespace pascualmg\cohete\ddd\Infrastructure\ReadModel\PostActivity;

use DateTimeImmutable;
use pascualmg\cohete\ddd\Domain\Entity\Post\ValueObject\Slug;
use pascualmg\cohete\ddd\Domain\ReadModel\PostActivity\PostActivityEntry;
use pascualmg\cohete\ddd\Domain\ReadModel\PostActivity\PostActivitySource;
use React\Mysql\MysqlClient;
use React\Mysql\MysqlResult;
use React\Promise\PromiseInterface;

/**
 * Fuente de la reconstrucción: lee el LADO DE ESCRITURA (tablas post y comment) con una sola
 * consulta agregada, sin traer los cuerpos de los artículos (el listado completo pesa megas).
 */
final class MysqlPostActivitySource implements PostActivitySource
{
    public function __construct(private readonly MysqlClient $mysqlClient)
    {
    }

    public function snapshot(): PromiseInterface
    {
        return $this->mysqlClient->query(
            'SELECT p.id, p.headline, p.author, p.slug, p.datePublished,
                    COUNT(c.id) AS comments, MAX(c.created_at) AS last_comment_at
             FROM post p LEFT JOIN comment c ON c.post_id = p.id
             GROUP BY p.id, p.headline, p.author, p.slug, p.datePublished'
        )->then(fn (MysqlResult $r): array => array_map(static function (array $row): PostActivityEntry {
            $published = new DateTimeImmutable($row['datePublished']);
            $lastComment = $row['last_comment_at'] !== null ? new DateTimeImmutable($row['last_comment_at']) : null;
            return PostActivityEntry::forPost(
                $row['id'],
                $row['headline'],
                $row['author'],
                // Posts antiguos sin slug guardado: se deriva del titular, igual que hace Post.
                (string) Slug::from($row['slug'] ?: $row['headline']),
                $published,
                (int) $row['comments'],
                $lastComment !== null && $lastComment > $published ? $lastComment : $published,
            );
        }, $r->resultRows));
    }
}
