<?php

declare(strict_types=1);

namespace pascualmg\cohete\ddd\Application\Post;

use pascualmg\cohete\ddd\Domain\Entity\Author\ValueObject\AuthorSlug;
use pascualmg\cohete\ddd\Domain\Entity\Post\Post;
use pascualmg\cohete\ddd\Domain\Entity\Post\ValueObject\Cadena;
use pascualmg\cohete\ddd\Domain\Entity\Post\ValueObject\Slug;
use pascualmg\cohete\ddd\Domain\Entity\PostRepository;
use pascualmg\cohete\ddd\Domain\Entity\PostsDeCadena;
use React\Promise\PromiseInterface;

use function React\Promise\all;
use function React\Promise\resolve;

/** De dónde viene un post, qué palabras siguen libres y quién ha cogido las otras. */
final readonly class FindCadena
{
    public function __construct(
        private PostRepository $posts,
        private PostsDeCadena $deCadena,
    ) {
    }

    /** @return PromiseInterface<Eslabones> */
    public function __invoke(Post $post): PromiseInterface
    {
        $cadena = $post->cadena();
        $anterior = $cadena->sigueSlug === null
            ? resolve(null)
            : $this->posts->findByAuthorAndSlug(AuthorSlug::from($cadena->sigueAutor), Slug::from($cadena->sigueSlug));

        return all([$anterior, $this->deCadena->findDeCadena()])->then(
            function (array $resultado) use ($post): Eslabones {
                [$anterior, $todos] = $resultado;

                return new Eslabones(
                    $anterior === null || $anterior->autodestruido ? null : $anterior,
                    self::palabrasDe($post, $todos),
                );
            }
        );
    }

    /**
     * Todas las palabras sin coger del blog, con el post que las deja.
     *
     * @return PromiseInterface<list<array{palabra: string, post: Post}>>
     */
    public function libres(): PromiseInterface
    {
        return $this->deCadena->findDeCadena()->then(function (array $todos): array {
            $libres = [];
            foreach ($todos as $post) {
                foreach (self::palabrasDe($post, $todos) as $hueco) {
                    if ($hueco['posts'] === []) {
                        $libres[] = ['palabra' => $hueco['palabra'], 'post' => $post];
                    }
                }
            }

            return $libres;
        });
    }

    /**
     * @param Post[] $todos
     * @return list<array{palabra: string, posts: list<Post>}>
     */
    private static function palabrasDe(Post $post, array $todos): array
    {
        $huecos = [];
        foreach ($post->cadena()->palabras as $palabra) {
            $huecos[Cadena::clave($palabra)] = ['palabra' => $palabra, 'posts' => []];
        }

        $autor = (string) AuthorSlug::from((string) $post->author);
        usort($todos, fn (Post $a, Post $b): int => strtotime((string) $a->datePublished) <=> strtotime((string) $b->datePublished));
        foreach ($todos as $otro) {
            $cadena = $otro->cadena();
            if ($cadena->sigueSlug !== (string) $post->slug || $cadena->sigueAutor !== $autor || (string) $otro->id === (string) $post->id) {
                continue;
            }
            // Una palabra cogida que el anterior no dejó también cuenta: la cadena no la pierde.
            $clave = Cadena::clave($cadena->palabra);
            $huecos[$clave] ??= ['palabra' => $cadena->palabra, 'posts' => []];
            $huecos[$clave]['posts'][] = $otro;
        }

        return array_values($huecos);
    }
}
