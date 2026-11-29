<?php

namespace pascualmg\cohete\ddd\Domain\ReadModel\PostActivity;

/** Cómo ordenar la "actividad del blog": por nº de comentarios o por lo último que se movió. */
enum ActivityOrder: string
{
    case Comments = 'comments';
    case Recent = 'recent';

    public static function fromQuery(?string $value): self
    {
        return self::tryFrom((string) $value) ?? self::Comments;
    }
}
