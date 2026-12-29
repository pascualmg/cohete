<?php

declare(strict_types=1);

namespace pascualmg\cohete\ddd\Domain\Entity\Post;

use pascualmg\cohete\ddd\Domain\Entity\Post\ValueObject\Autodestruccion;
use pascualmg\cohete\ddd\Domain\Entity\Post\ValueObject\Slug;
use pascualmg\cohete\ddd\Domain\Entity\PostRepository;
use pascualmg\cohete\ddd\Infrastructure\Repository\Post\PostRepositoryConAutodestruccion;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\UsesNamespace;
use PHPUnit\Framework\TestCase;

use function React\Async\await;
use function React\Promise\resolve;

#[CoversClass(Autodestruccion::class)]
#[CoversClass(PostRepositoryConAutodestruccion::class)]
#[UsesNamespace("pascualmg\\cohete")]
final class AutodestruccionTest extends TestCase
{
    private const PUBLICADO = '2026-12-29T11:00:00+00:00';

    public static function buenas(): iterable
    {
        yield ['30m', '2026-12-29T11:30:00+00:00'];
        yield ['24h', '2026-12-30T11:00:00+00:00'];
        yield ['7D', '2027-01-05T11:00:00+00:00'];
        yield ['2026-12-31 23:59', '2026-12-31T22:59:00+00:00'];
    }

    #[DataProvider('buenas')]
    public function test_cuando(string $valor, string $esperado): void
    {
        $mecha = Autodestruccion::deOrg("#+TITLE: x\n\n#+AUTODESTRUCCION: {$valor}\n\nhola", new \DateTimeImmutable(self::PUBLICADO));

        self::assertEquals(new \DateTimeImmutable($esperado), $mecha?->cuando);
        self::assertEquals($mecha, Autodestruccion::deOrg($mecha->comoLinea(), new \DateTimeImmutable()));
    }

    public static function malas(): iterable
    {
        yield [''];
        yield ['0h'];
        yield ['pronto'];
        yield ['24'];
        yield ['2026-02-31 10:00'];
        yield ['9999999d'];
    }

    #[DataProvider('malas')]
    public function test_lo_que_no_se_entiende_se_rechaza(string $valor): void
    {
        $this->expectException(\InvalidArgumentException::class);
        Autodestruccion::deOrg("#+AUTODESTRUCCION: {$valor}", new \DateTimeImmutable());
    }

    public function test_la_linea_dentro_del_texto_no_cuenta(): void
    {
        self::assertNull(Autodestruccion::deOrg("#+TITLE: x\n\nSe pone así:\n#+AUTODESTRUCCION: 1m", new \DateTimeImmutable()));
        self::assertNull(Autodestruccion::deOrg(null, new \DateTimeImmutable()));
    }

    public function test_antes_de_la_hora_se_lee_y_despues_solo_quedan_cenizas(): void
    {
        $posts = [$this->post('secreto', "#+AUTODESTRUCCION: 1h\n"), $this->post('normal', null)];
        $ahora = new \DateTimeImmutable('2026-12-29T11:59:59+00:00');
        $repo = new PostRepositoryConAutodestruccion($this->repositorioCon($posts), static function () use (&$ahora) {
            return $ahora;
        });

        self::assertCount(2, await($repo->findAll()));
        self::assertSame('El secreto', (string) await($repo->findBySlug(Slug::from('secreto')))->articleBody);

        $ahora = new \DateTimeImmutable('2026-12-29T12:00:00+00:00');

        self::assertSame(['normal'], array_map(static fn (Post $p): string => (string) $p->slug, await($repo->findAll())));
        $quemado = await($repo->findBySlug(Slug::from('secreto')));
        self::assertTrue($quemado->autodestruido);
        self::assertStringNotContainsStringIgnoringCase('el secreto', json_encode($quemado, JSON_THROW_ON_ERROR));
        self::assertSame((string) $posts[0]->id, (string) $quemado->id);
        self::assertFalse(await($repo->findBySlug(Slug::from('normal')))->autodestruido);
    }

    private function post(string $slug, ?string $org): Post
    {
        return Post::fromPrimitives((string) ValueObject\PostId::v4(), "Titular {$slug}", "El {$slug}", 'Ana', self::PUBLICADO, $org, $slug);
    }

    /** @param Post[] $posts */
    private function repositorioCon(array $posts): PostRepository
    {
        $repo = $this->createStubForIntersectionOfInterfaces([PostRepository::class, \pascualmg\cohete\ddd\Domain\Entity\PostsDeCadena::class, \pascualmg\cohete\ddd\Domain\Entity\PostsConVistas::class]);
        $repo->method('findAll')->willReturn(resolve($posts));
        $repo->method('findBySlug')->willReturnCallback(static fn (Slug $slug) => resolve(
            array_values(array_filter($posts, static fn (Post $p): bool => (string) $p->slug === (string) $slug))[0] ?? null
        ));

        return $repo;
    }
}
