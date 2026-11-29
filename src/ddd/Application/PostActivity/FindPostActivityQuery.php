<?php

namespace pascualmg\cohete\ddd\Application\PostActivity;

use pascualmg\cohete\ddd\Domain\ReadModel\PostActivity\ActivityOrder;

/** Query (CQRS, lado lectura): "dame los N posts con más actividad, ordenados así". Pura petición, sin lógica. */
final readonly class FindPostActivityQuery
{
    public const DEFAULT_LIMIT = 5;
    public const MAX_LIMIT = 50;

    public int $limit;

    public function __construct(?int $limit = null, public ActivityOrder $order = ActivityOrder::Comments)
    {
        $this->limit = max(1, min(self::MAX_LIMIT, $limit ?? self::DEFAULT_LIMIT));
    }
}
