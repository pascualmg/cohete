<?php

namespace pascualmg\cohete\ddd\Domain\ReadModel\PostActivity;

use DateTimeImmutable;
use React\Promise\PromiseInterface;

/**
 * Puerto del modelo de LECTURA "actividad del blog" (lado Query de CQRS).
 *
 * Lado de escritura: post y comment (agregados, reglas, eventos de dominio). Nadie aquí los toca.
 * Lado de lectura: esta tabla desnormalizada, hecha a medida de la pregunta "qué posts se mueven".
 * La alimenta SOLO el proyector (métodos de arriba) y la consulta la lee SOLO por top().
 * Es desechable: replaceAll() permite reconstruirla entera desde la escritura.
 */
interface PostActivityReadModel
{
    /**
     * Alta o refresco de un post. Idempotente: si ya existe actualiza headline/author/slug/url
     * pero conserva comentarios y última actividad (un post editado no es actividad).
     *
     * @return PromiseInterface<null>
     */
    public function upsertPost(PostActivityEntry $entry): PromiseInterface;

    /** @return PromiseInterface<null> */
    public function removePost(string $postId): PromiseInterface;

    /**
     * Un comentario más en ese post y última actividad = $at. Si el post no está proyectado no hace nada.
     *
     * @return PromiseInterface<null>
     */
    public function registerComment(string $postId, DateTimeImmutable $at): PromiseInterface;

    /**
     * Vacía la proyección y la deja exactamente con $entries.
     *
     * @param list<PostActivityEntry> $entries
     * @return PromiseInterface<null>
     */
    public function replaceAll(array $entries): PromiseInterface;

    /** @return PromiseInterface<bool> */
    public function isEmpty(): PromiseInterface;

    /** @return PromiseInterface<list<PostActivityEntry>> */
    public function top(int $limit, ActivityOrder $order): PromiseInterface;
}
