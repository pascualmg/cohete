<?php

namespace pascualmg\cohete\ddd\Domain\ReadModel\PostActivity;

use DateTimeImmutable;
use pascualmg\cohete\ddd\Domain\Entity\Author\ValueObject\AuthorSlug;

/**
 * Una fila del modelo de LECTURA "actividad del blog".
 *
 * No es una entidad ni un agregado: no tiene reglas ni comportamiento. Es un DTO inmutable con
 * los datos ya masticados para mostrarse (url calculada, nº de comentarios precontado). Si
 * mañana se pierde, se recalcula entero desde las tablas de escritura (ver PostActivityProjector::rebuild).
 */
final readonly class PostActivityEntry
{
    private const BASE_URL = 'https://pascualmg.dev/blog';

    public function __construct(
        public string $postId,
        public string $headline,
        public string $author,
        public string $slug,
        public string $url,
        public int $comments,
        public DateTimeImmutable $lastActivityAt,
        public DateTimeImmutable $publishedAt,
    ) {
    }

    /** URL pública del post: /blog/<AuthorSlug>/<slug> (misma regla que el resto del sitio). */
    public static function urlFor(string $author, string $slug): string
    {
        return self::BASE_URL . '/' . AuthorSlug::from($author) . '/' . $slug;
    }

    /** Fila de un post recién visto: la actividad arranca en su fecha de publicación. */
    public static function forPost(
        string $postId,
        string $headline,
        string $author,
        string $slug,
        DateTimeImmutable $publishedAt,
        int $comments = 0,
        ?DateTimeImmutable $lastActivityAt = null,
    ): self {
        return new self(
            $postId,
            $headline,
            $author,
            $slug,
            self::urlFor($author, $slug),
            $comments,
            $lastActivityAt ?? $publishedAt,
            $publishedAt,
        );
    }
}
