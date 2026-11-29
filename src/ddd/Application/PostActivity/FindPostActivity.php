<?php

namespace pascualmg\cohete\ddd\Application\PostActivity;

use pascualmg\cohete\ddd\Domain\ReadModel\PostActivity\PostActivityReadModel;
use React\Promise\PromiseInterface;

/**
 * Manejador de la query. Lee SOLO del read model: no conoce PostRepository ni CommentRepository,
 * y eso es justo lo que hace CQRS: la lectura no toca el modelo de escritura.
 */
final readonly class FindPostActivity
{
    public function __construct(private PostActivityReadModel $readModel)
    {
    }

    /** @return PromiseInterface<list<\pascualmg\cohete\ddd\Domain\ReadModel\PostActivity\PostActivityEntry>> */
    public function __invoke(FindPostActivityQuery $query): PromiseInterface
    {
        return $this->readModel->top($query->limit, $query->order);
    }
}
