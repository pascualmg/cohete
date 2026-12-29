<?php

declare(strict_types=1);

namespace pascualmg\cohete\ddd\Infrastructure\Repository\Post;

use pascualmg\cohete\ddd\Domain\Entity\Author\ValueObject\AuthorSlug;
use pascualmg\cohete\ddd\Domain\Entity\Post\Post;
use pascualmg\cohete\ddd\Domain\Entity\Post\ValueObject\PostId;
use pascualmg\cohete\ddd\Domain\Entity\Post\ValueObject\Slug;
use pascualmg\cohete\ddd\Domain\Entity\PostRepository;
use pascualmg\cohete\ddd\Domain\Entity\PostsConVistas;
use pascualmg\cohete\ddd\Domain\Entity\PostsDeCadena;
use React\Promise\PromiseInterface;

/**
 * El único sitio donde se decide qué se ve de un post. Pasada su hora o gastadas sus vistas, no sale en las listas
 * y por su enlace solo quedan las cenizas; mientras le quedan vistas contadas, sale sellado (sin texto ni .org). Vale igual para la web, el RSS, la API y el MCP.
 */
final readonly class PostRepositoryConAutodestruccion implements PostRepository, PostsDeCadena, PostsConVistas
{
    /** @param null|\Closure(): \DateTimeImmutable $reloj */
    public function __construct(private PostRepository&PostsDeCadena&PostsConVistas $posts, private ?\Closure $reloj = null)
    {
    }

    public function findAll(): PromiseInterface
    {
        return $this->posts->findAll()->then(
            $this->losQueSeVen(...)
        );
    }

    public function findDeCadena(): PromiseInterface
    {
        return $this->posts->findDeCadena()->then(
            $this->losQueSeVen(...)
        );
    }

    public function findById(PostId $postId): PromiseInterface
    {
        return $this->posts->findById($postId)->then($this->loQueSeVe(...));
    }

    public function findBySlug(Slug $slug): PromiseInterface
    {
        return $this->posts->findBySlug($slug)->then($this->loQueSeVe(...));
    }

    public function findByAuthorAndSlug(AuthorSlug $authorSlug, Slug $slug): PromiseInterface
    {
        return $this->posts->findByAuthorAndSlug($authorSlug, $slug)->then($this->loQueSeVe(...));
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

    public function abrir(PostId $postId): PromiseInterface
    {
        return $this->posts->abrir($postId)->then(
            fn (?Post $post): ?Post => $post !== null && $this->haPasado($post) ? $post->cenizas() : $post
        );
    }

    public function gastarVista(PostId $postId): PromiseInterface
    {
        return $this->posts->gastarVista($postId)->then(
            fn (?Post $post): ?Post => $post !== null && $this->haPasado($post) ? null : $post
        );
    }

    public function reponerVistas(PostId $postId): PromiseInterface
    {
        return $this->posts->reponerVistas($postId);
    }

    private function loQueSeVe(?Post $post): ?Post
    {
        if ($post === null) {
            return null;
        }
        if ($this->haPasado($post) || $post->agotado()) {
            return $post->cenizas();
        }

        return $post->vistas() === null ? $post : $post->sellar();
    }

    /** @param Post[] $posts */
    private function losQueSeVen(array $posts): array
    {
        $visibles = array_map($this->loQueSeVe(...), $posts);

        return array_values(array_filter($visibles, fn (Post $p): bool => !$p->autodestruido));
    }

    private function haPasado(Post $post): bool
    {
        $ahora = $this->reloj === null ? new \DateTimeImmutable() : ($this->reloj)();

        return $post->autodestruccion()?->haPasado($ahora) ?? false;
    }
}
