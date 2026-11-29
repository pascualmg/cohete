<?php

namespace pascualmg\cohete\ddd\Application\PostActivity;

use Cohete\Bus\MessageBus;
use DateTimeImmutable;
use pascualmg\cohete\ddd\Domain\Entity\Post\Post;
use pascualmg\cohete\ddd\Domain\ReadModel\PostActivity\PostActivityEntry;
use pascualmg\cohete\ddd\Domain\ReadModel\PostActivity\PostActivityReadModel;
use pascualmg\cohete\ddd\Domain\ReadModel\PostActivity\PostActivitySource;
use Psr\Log\LoggerInterface;
use React\Promise\PromiseInterface;

use function React\Promise\resolve;

/**
 * PROYECTOR de "actividad del blog": el puente entre el lado de escritura y el de lectura.
 *
 * - Escritura: post y comentarios publican eventos de dominio en el bus y se olvidan.
 * - Lectura: el read model (post_activity) guarda la respuesta ya calculada.
 * - Este proyector escucha los eventos y mantiene la lectura al día. Es el único que la escribe.
 *
 * Vive en Application (no en Infrastructure) porque las reglas de la proyección (qué evento
 * cambia qué) son lógica de aplicación; el SQL está detrás de la interfaz PostActivityReadModel.
 * Por eso se puede testear con un read model en memoria, sin base de datos.
 *
 * Tolerante: un fallo se loguea y ya. Una proyección rota nunca debe tumbar el blog; para
 * eso está rebuild(), que la recalcula entera desde las tablas de escritura.
 * Límite conocido: el evento de comentario no se deduplica (si el bus entregara dos veces el
 * mismo, contaría dos). Es el trade-off de una proyección incremental; rebuild() lo corrige.
 */
final class PostActivityProjector
{
    public function __construct(
        private readonly PostActivityReadModel $readModel,
        private readonly PostActivitySource $source,
        private readonly LoggerInterface $logger,
    ) {
    }

    public function listenTo(MessageBus $bus): void
    {
        $bus->subscribe('domain_event.post_created', fn ($data) => $this->onPostCreated($data));
        $bus->subscribe('domain_event.post_updated', fn ($data) => $this->onPostUpdated($data));
        $bus->subscribe('domain_event.post_deleted', fn ($data) => $this->onPostDeleted($data));
        $bus->subscribe('domain_event.comment_published', fn ($data) => $this->onCommentPublished($data));
    }

    /** post_created -> fila nueva con 0 comentarios. Payload: [$post]. */
    public function onPostCreated(mixed $data): PromiseInterface
    {
        return $this->guard('post_created', fn () => $this->upsert($data));
    }

    /** post_updated -> refresca titular/slug/url; comentarios y actividad no se tocan. Payload: [$post]. */
    public function onPostUpdated(mixed $data): PromiseInterface
    {
        return $this->guard('post_updated', fn () => $this->upsert($data));
    }

    /** post_deleted -> borra la fila. Payload: [$id] (PostId o string). */
    public function onPostDeleted(mixed $data): PromiseInterface
    {
        return $this->guard('post_deleted', function () use ($data) {
            $id = is_array($data) ? ($data[0] ?? null) : $data;
            return $id === null ? resolve(null) : $this->readModel->removePost((string) $id);
        });
    }

    /** comment_published -> comments + 1 y última actividad = ahora. Payload: ['commentId','postId','authorName']. */
    public function onCommentPublished(mixed $data): PromiseInterface
    {
        return $this->guard('comment_published', function () use ($data) {
            if (!is_array($data) || !isset($data['postId'])) {
                return resolve(null);
            }
            return $this->readModel->registerComment((string) $data['postId'], new DateTimeImmutable());
        });
    }

    /** Vacía la proyección y la recalcula desde las tablas de escritura. */
    public function rebuild(): PromiseInterface
    {
        return $this->guard('rebuild', fn () => $this->source->snapshot()->then(
            fn (array $entries) => $this->readModel->replaceAll($entries)->then(function () use ($entries) {
                $this->logger->info('post_activity reconstruida', ['posts' => count($entries)]);
                return count($entries);
            })
        ));
    }

    /** Arranque: si la proyección está vacía (primer despliegue, tabla recién creada) se rellena sola. */
    public function rebuildIfEmpty(): PromiseInterface
    {
        return $this->guard('rebuildIfEmpty', fn () => $this->readModel->isEmpty()->then(
            fn (bool $empty) => $empty ? $this->rebuild() : null
        ));
    }

    private function upsert(mixed $data): PromiseInterface
    {
        $post = is_array($data) ? ($data[0] ?? null) : $data;
        if (!$post instanceof Post) {
            return resolve(null);
        }
        $p = $post->jsonSerialize();

        return $this->readModel->upsertPost(PostActivityEntry::forPost(
            $p['id'],
            $p['headline'],
            $p['author'],
            $p['slug'],
            new DateTimeImmutable($p['datePublished']),
        ));
    }

    /** Ejecuta, y si algo revienta (síncrono o promesa rechazada) lo loguea y devuelve una promesa resuelta. */
    private function guard(string $what, callable $work): PromiseInterface
    {
        $log = fn (\Throwable $e) => $this->logger->error("post_activity: fallo en {$what}", ['error' => $e->getMessage()]);
        try {
            return $work()->then(null, function (\Throwable $e) use ($log) {
                $log($e);
                return null;
            });
        } catch (\Throwable $e) {
            $log($e);
            return resolve(null);
        }
    }
}
