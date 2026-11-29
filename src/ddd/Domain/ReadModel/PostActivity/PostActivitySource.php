<?php

namespace pascualmg\cohete\ddd\Domain\ReadModel\PostActivity;

use React\Promise\PromiseInterface;

/**
 * De dónde sale la verdad para reconstruir la proyección: el lado de ESCRITURA (tablas post y comment).
 *
 * Es el único sitio donde el lado de lectura mira al de escritura, y solo lo usa rebuild().
 * Las consultas HTTP jamás pasan por aquí.
 */
interface PostActivitySource
{
    /**
     * Estado actual de todos los posts con su nº de comentarios y último comentario.
     *
     * @return PromiseInterface<list<PostActivityEntry>>
     */
    public function snapshot(): PromiseInterface;
}
