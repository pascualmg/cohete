<?php

declare(strict_types=1);

namespace pascualmg\cohete\ddd\Infrastructure\Repository\Post;

use pascualmg\cohete\ddd\Domain\Entity\Author\ValueObject\AuthorSlug;
use pascualmg\cohete\ddd\Domain\Entity\Post\Post;
use pascualmg\cohete\ddd\Domain\Entity\Post\ValueObject\PostId;
use pascualmg\cohete\ddd\Domain\Entity\Post\ValueObject\Slug;
use pascualmg\cohete\ddd\Domain\Entity\PostRepository;
use pascualmg\cohete\ddd\Domain\Entity\PostsDeCadena;
use React\Promise\PromiseInterface;

/**
 * El único sitio donde se decide que un post ya no existe: pasada su hora, no sale en las listas y, si se pide
 * por su enlace, solo quedan las cenizas (sin texto ni .org). Vale igual para la web, el RSS, la API y el MCP.
 */
final readonly class PostRepositoryConAutodestruccion implements PostRepository, PostsDeCadena
{
    /** @param null|\Closure(): \DateTimeImmutable $reloj */
    public function __construct(private PostRepository&PostsDeCadena $posts, private ?\Closure $reloj = null)
    {
    }

    public function findAll(): PromiseInterface
    {
        return $this->posts->findAll()->then(
            fn (array $posts): array => array_values(array_filter($posts, fn (Post $p): bool => !$this->haPasado($p)))
        );
    }

    public function findDeCadena(): PromiseInterface
    {
        return $this->posts->findDeCadena()->then(
            fn (array $posts): array => array_values(array_filter($posts, fn (Post $p): bool => !$this->haPasado($p)))
        );
    }

    public function findById(PostId $postId): PromiseInterface
    {
        return $this->posts->findById($postId)->then($this->cenizasSiToca(...));
    }

    public function findBySlug(Slug $slug): PromiseInterface
    {
        return $this->posts->findBySlug($slug)->then($this->cenizasSiToca(...));
    }

    public function findByAuthorAndSlug(AuthorSlug $authorSlug, Slug $slug): PromiseInterface
    {
        return $this->posts->findByAuthorAndSlug($authorSlug, $slug)->then($this->cenizasSiToca(...));
    }

    public function save(Post $postToCreate): PromiseInterface
    {
        return $this->posts->save($postToCreate);
    }

    public function update(Post $post): PromiseInterface
    {
        return $this->posts->update($post);
    }

    public function delete(PostId $postId): PromiseInterface
    {
        return $this->posts->delete($postId);
    }

    private function cenizasSiToca(?Post $post): ?Post
    {
        return $post !== null && $this->haPasado($post) ? $post->cenizas() : $post;
    }

    private function haPasado(Post $post): bool
    {
        $ahora = $this->reloj === null ? new \DateTimeImmutable() : ($this->reloj)();

        return $post->autodestruccion()?->haPasado($ahora) ?? false;
    }
}
