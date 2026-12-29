<?php

declare(strict_types=1);

namespace pascualmg\cohete\ddd\Application\Post;

use pascualmg\cohete\ddd\Domain\Entity\Post\Post;

/** Lo que rodea a un post en su cadena. */
final readonly class Eslabones
{
    /**
     * @param ?Post $anterior  null si no sigue a nadie o si aquel ya no está
     * @param list<array{palabra: string, posts: list<Post>}> $palabras  sin posts = libre
     */
    public function __construct(
        public ?Post $anterior,
        public array $palabras,
    ) {
    }
}
