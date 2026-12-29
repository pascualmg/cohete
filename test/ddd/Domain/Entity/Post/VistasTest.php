<?php

declare(strict_types=1);

namespace pascualmg\cohete\ddd\Domain\Entity\Post;

use pascualmg\cohete\ddd\Domain\Entity\Post\ValueObject\Vistas;
use pascualmg\cohete\ddd\Domain\Entity\PostRepository;
use pascualmg\cohete\ddd\Domain\Entity\PostsConVistas;
use pascualmg\cohete\ddd\Domain\Entity\PostsDeCadena;
use pascualmg\cohete\ddd\Infrastructure\Repository\Post\PostRepositoryConAutodestruccion;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\UsesNamespace;
use PHPUnit\Framework\TestCase;

use function React\Async\await;
use function React\Promise\resolve;

#[CoversClass(Vistas::class)]
#[CoversClass(Post::class)]
#[CoversClass(PostRepositoryConAutodestruccion::class)]
#[UsesNamespace("pascualmg\\cohete")]
final class VistasTest extends TestCase
{
    public function test_se_lee_de_la_cabecera(): void
    {
        self::assertSame(1, Vistas::deOrg("#+TITLE: x\n\n#+VISTAS: 1\n\nhola"));
        self::assertSame(10, Vistas::deOrg("#+vistas:10"));
        self::assertNull(Vistas::deOrg("#+TITLE: x\n\nUn ejemplo:\n#+VISTAS: 1"));
        self::assertNull(Vistas::deOrg(null));
    }

    public static function malas(): iterable
    {
        foreach (['0', '11', '-1', 'una', '1.5', '', '1 vez'] as $valor) {
            yield "«{$valor}»" => [$valor];
        }
    }

    #[DataProvider('malas')]
    public function test_mal_escrita_no_se_publica(string $valor): void
    {
        $this->expectException(\InvalidArgumentException::class);
        Vistas::deOrg("#+VISTAS: {$valor}\n\nhola");
    }

    public function test_sellado_no_lleva_el_texto_pero_si_la_cabecera(): void
    {
        $org = "#+TITLE: t\r\n#+VISTAS: 2\r\n#+PALABRAS: aura\r\n#+AUTODESTRUCCION: 3m\r\n\r\nel secreto\r\n#+PALABRAS: otro secreto";
        $visto = await($this->repositorio(self::post($org))->findById(self::post($org)->id));

        self::assertTrue($visto->sellado);
        self::assertStringNotContainsString('secreto', json_encode($visto, JSON_UNESCAPED_UNICODE));
        self::assertSame("#+VISTAS: 2\n#+PALABRAS: aura\n#+AUTODESTRUCCION: 3m", $visto->orgSource);
        self::assertSame(2, $visto->jsonSerialize()['vistasQuedan']);
        self::assertStringContainsString('#+VISTAS: 2', $visto->cabeceraQueSeConserva());
    }

    public function test_agotado_queda_en_cenizas_fuera_de_las_listas_y_editarlo_no_lo_destapa(): void
    {
        $agotado = self::post("#+VISTAS: 1\n\nel secreto", 1);
        $repo = $this->repositorio($agotado);
        $visto = await($repo->findById($agotado->id));

        self::assertTrue($visto->autodestruido);
        self::assertNull($visto->orgSource);
        self::assertStringNotContainsString('secreto', json_encode($visto));
        self::assertSame([], await($repo->findAll()));
        self::assertSame([], await($repo->findDeCadena()));
        self::assertSame('#+VISTAS: 1', $visto->cabeceraQueSeConserva());
    }

    public function test_un_post_normal_ni_se_toca(): void
    {
        $normal = self::post("#+TITLE: t\n\nhola");

        self::assertSame($normal, await($this->repositorio($normal)->findById($normal->id)));
        self::assertNull($normal->cabeceraQueSeConserva());
    }

    private static function post(string $org, int $gastadas = 0): Post
    {
        return Post::fromPrimitives(
            '00000000-0000-4000-8000-000000000001', 'Titulo', '<p>el secreto</p>', 'Ana',
            (new \DateTimeImmutable())->format(\DateTimeInterface::ATOM), $org, 'titulo', null, $gastadas
        );
    }

    private function repositorio(Post $post): PostRepositoryConAutodestruccion
    {
        $repo = $this->createStubForIntersectionOfInterfaces([PostRepository::class, PostsDeCadena::class, PostsConVistas::class]);
        $repo->method('findById')->willReturn(resolve($post));
        $repo->method('findAll')->willReturn(resolve([$post]));
        $repo->method('findDeCadena')->willReturn(resolve([$post]));

        return new PostRepositoryConAutodestruccion($repo);
    }
}
