<?php

namespace pascualmg\cohete\ddd\Application\PostActivity;

use Cohete\Bus\Message;
use Cohete\Bus\MessageBus;
use DateTimeImmutable;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use pascualmg\cohete\ddd\Domain\Entity\Post\Post;
use pascualmg\cohete\ddd\Domain\Entity\Post\ValueObject\PostId;
use pascualmg\cohete\ddd\Domain\ReadModel\PostActivity\PostActivityEntry;
use pascualmg\cohete\ddd\Domain\ReadModel\PostActivity\PostActivitySource;
use Psr\Log\LoggerInterface;
use React\Promise\PromiseInterface;

use function React\Promise\resolve;

#[CoversClass(PostActivityProjector::class)]
#[CoversClass(PostActivityEntry::class)]
final class PostActivityProjectorTest extends TestCase
{
    private const ID = '11111111-1111-4111-8111-111111111111';

    private InMemoryPostActivityReadModel $readModel;
    private PostActivityProjector $projector;
    /** @var list<PostActivityEntry> */
    private array $snapshot = [];

    protected function setUp(): void
    {
        $this->readModel = new InMemoryPostActivityReadModel();
        $snapshot = &$this->snapshot;
        $source = new class ($snapshot) implements PostActivitySource {
            public function __construct(private array &$snapshot)
            {
            }

            public function snapshot(): PromiseInterface
            {
                return resolve($this->snapshot);
            }
        };
        $this->projector = new PostActivityProjector($this->readModel, $source, $this->createStub(LoggerInterface::class));
    }

    private function post(string $headline = 'Hola Mundo', string $id = self::ID): Post
    {
        return Post::fromPrimitives($id, $headline, 'cuerpo', 'Pascual Muñoz', '2026-11-01T10:00:00+00:00');
    }

    public function test_post_created_crea_fila_con_cero_comentarios_y_url_canonica(): void
    {
        $this->projector->onPostCreated([$this->post()]);

        $row = $this->readModel->rows[self::ID];
        $this->assertSame(0, $row->comments);
        $this->assertSame('Hola Mundo', $row->headline);
        $this->assertSame('https://pascualmg.dev/blog/pascual-munoz/hola-mundo', $row->url);
        $this->assertEquals($row->publishedAt, $row->lastActivityAt);
    }

    public function test_post_created_repetido_es_idempotente_y_no_resetea_comentarios(): void
    {
        $this->projector->onPostCreated([$this->post()]);
        $this->projector->onCommentPublished(['commentId' => 'c1', 'postId' => self::ID, 'authorName' => 'x']);
        $this->projector->onPostCreated([$this->post()]);

        $this->assertCount(1, $this->readModel->rows);
        $this->assertSame(1, $this->readModel->rows[self::ID]->comments);
    }

    public function test_comment_published_suma_uno_y_mueve_la_ultima_actividad(): void
    {
        $this->projector->onPostCreated([$this->post()]);
        $this->projector->onCommentPublished(['commentId' => 'c1', 'postId' => self::ID, 'authorName' => 'x']);
        $this->projector->onCommentPublished(['commentId' => 'c2', 'postId' => self::ID, 'authorName' => 'y']);

        $row = $this->readModel->rows[self::ID];
        $this->assertSame(2, $row->comments);
        $this->assertGreaterThan($row->publishedAt, $row->lastActivityAt);
    }

    public function test_comentario_de_un_post_desconocido_se_ignora(): void
    {
        $this->projector->onCommentPublished(['commentId' => 'c1', 'postId' => self::ID, 'authorName' => 'x']);
        $this->assertSame([], $this->readModel->rows);
    }

    public function test_post_updated_refresca_titular_y_url_pero_conserva_comentarios_y_actividad(): void
    {
        $this->projector->onPostCreated([$this->post()]);
        $this->projector->onCommentPublished(['commentId' => 'c1', 'postId' => self::ID, 'authorName' => 'x']);
        $activity = $this->readModel->rows[self::ID]->lastActivityAt;

        $this->projector->onPostUpdated([$this->post('Titular Nuevo')]);

        $row = $this->readModel->rows[self::ID];
        $this->assertSame('Titular Nuevo', $row->headline);
        $this->assertStringEndsWith('/titular-nuevo', $row->url);
        $this->assertSame(1, $row->comments);
        $this->assertEquals($activity, $row->lastActivityAt);
    }

    public function test_post_updated_sin_fila_previa_la_crea(): void
    {
        $this->projector->onPostUpdated([$this->post()]);
        $this->assertArrayHasKey(self::ID, $this->readModel->rows);
    }

    public function test_post_deleted_borra_la_fila_aceptando_postid_o_string_y_es_idempotente(): void
    {
        $this->projector->onPostCreated([$this->post()]);
        $this->projector->onPostDeleted([PostId::from(self::ID)]);
        $this->assertSame([], $this->readModel->rows);

        $this->projector->onPostDeleted([self::ID]);   // segundo borrado: no pasa nada
        $this->assertSame([], $this->readModel->rows);
    }

    public function test_payloads_basura_no_rompen_nada(): void
    {
        $this->projector->onPostCreated('nada');
        $this->projector->onPostDeleted([]);
        $this->projector->onCommentPublished(['sin' => 'postId']);
        $this->assertSame([], $this->readModel->rows);
    }

    public function test_si_el_read_model_falla_se_loguea_y_no_revienta(): void
    {
        $logger = $this->createMock(LoggerInterface::class);
        $logger->expects($this->once())->method('error');
        $projector = new PostActivityProjector($this->readModel, $this->createStub(PostActivitySource::class), $logger);
        $this->readModel->failNext = true;

        $projector->onPostCreated([$this->post()]);
        $this->assertSame([], $this->readModel->rows);
    }

    public function test_rebuild_vacia_y_recalcula_desde_la_fuente(): void
    {
        $this->readModel->rows['viejo'] = PostActivityEntry::forPost('viejo', 'Fantasma', 'a', 'f', new DateTimeImmutable());
        $this->snapshot = [PostActivityEntry::forPost(self::ID, 'Real', 'Pascual', 'real', new DateTimeImmutable('2026-11-01'), 3)];

        $this->projector->rebuild();

        $this->assertSame([self::ID], array_keys($this->readModel->rows));
        $this->assertSame(3, $this->readModel->rows[self::ID]->comments);
    }

    public function test_rebuild_if_empty_solo_reconstruye_con_la_proyeccion_vacia(): void
    {
        $this->snapshot = [PostActivityEntry::forPost(self::ID, 'Real', 'Pascual', 'real', new DateTimeImmutable('2026-11-01'), 3)];
        $this->projector->rebuildIfEmpty();
        $this->assertCount(1, $this->readModel->rows);

        $this->snapshot = [];   // si ahora la fuente cambiara, una proyección con datos NO se toca
        $this->projector->rebuildIfEmpty();
        $this->assertCount(1, $this->readModel->rows);
    }

    public function test_listen_to_se_suscribe_a_los_cuatro_eventos(): void
    {
        $bus = new class implements MessageBus {
            public array $names = [];
            public function publish(Message $message): void
            {
            }
            public function subscribe(string $messageName, callable $listener): void
            {
                $this->names[] = $messageName;
            }
        };
        $this->projector->listenTo($bus);
        $this->assertSame([
            'domain_event.post_created', 'domain_event.post_updated',
            'domain_event.post_deleted', 'domain_event.comment_published',
        ], $bus->names);
    }
}
