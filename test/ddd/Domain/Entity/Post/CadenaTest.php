<?php

declare(strict_types=1);

namespace pascualmg\cohete\ddd\Domain\Entity\Post;

use pascualmg\cohete\ddd\Application\Post\Eslabones;
use pascualmg\cohete\ddd\Application\Post\FindCadena;
use pascualmg\cohete\ddd\Domain\Entity\Post\ValueObject\Cadena;
use pascualmg\cohete\ddd\Domain\Entity\PostRepository;
use pascualmg\cohete\ddd\Domain\Entity\PostsDeCadena;
use pascualmg\cohete\ddd\Infrastructure\HttpServer\RequestHandler\CadenaHtml;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\UsesNamespace;
use PHPUnit\Framework\TestCase;

use function React\Async\await;
use function React\Promise\resolve;

#[CoversClass(Cadena::class)]
#[CoversClass(FindCadena::class)]
#[CoversClass(CadenaHtml::class)]
#[UsesNamespace("pascualmg\\cohete")]
final class CadenaTest extends TestCase
{
    public function test_lee_la_cabecera(): void
    {
        $cadena = Cadena::deOrg("#+TITLE: x\n#+PALABRAS: aura,  six   seven, Aura, \n#+sigue: https://ejemplo.dev/blog/Ana/El-Primero/\n#+PALABRA: pick me\n\ntexto");

        self::assertSame(['aura', 'six seven'], $cadena->palabras);
        self::assertSame(['ana', 'el-primero', 'pick me'], [$cadena->sigueAutor, $cadena->sigueSlug, $cadena->palabra]);
        self::assertEquals($cadena, Cadena::deOrg($cadena->comoLineas()));
    }

    public function test_las_lineas_dentro_del_texto_no_cuentan(): void
    {
        $cadena = Cadena::deOrg("#+TITLE: x\n\nUn ejemplo:\n#+PALABRAS: aura\n#+SIGUE: ana/a\n#+PALABRA: aura");

        self::assertSame([], $cadena->palabras);
        self::assertNull($cadena->sigueSlug);
    }

    public function test_limita_cuantas_y_como_de_largas(): void
    {
        $cadena = Cadena::deOrg('#+PALABRAS: ' . str_repeat('x', 80) . ',b,c,d,e,f,g,h,i,j');

        self::assertCount(8, $cadena->palabras);
        self::assertSame(30, mb_strlen($cadena->palabras[0]));
    }

    public function test_media_cadena_no_se_publica(): void
    {
        Cadena::validar("#+TITLE: suelto\n\nhola");
        foreach (["#+SIGUE: ana/a", "#+PALABRA: aura", "#+SIGUE: sin-barra\n#+PALABRA: aura"] as $mala) {
            try {
                Cadena::validar($mala);
                self::fail("Tenía que rechazar: {$mala}");
            } catch (\InvalidArgumentException $e) {
                self::assertStringContainsString('#+SIGUE', $e->getMessage());
            }
        }
    }

    public function test_editar_sin_org_conserva_la_cadena(): void
    {
        $post = self::post('a', 'Ana', "#+PALABRAS: aura\n#+SIGUE: eva/e\n#+PALABRA: npc\n#+AUTODESTRUCCION: 2027-01-01 10:00\n\nx");
        $conservada = $post->cabeceraQueSeConserva();

        self::assertNotNull($conservada);
        self::assertEquals($post->cadena(), Cadena::deOrg($conservada));
        self::assertStringContainsString('#+AUTODESTRUCCION: 2027-01-01 10:00', $conservada);
        self::assertNull(self::post('b', 'Ana', "#+TITLE: b\n\nx")->cabeceraQueSeConserva());
    }

    public function test_libres_cogidas_y_dos_con_la_misma(): void
    {
        $primero = self::post('primero', 'Ana', '#+PALABRAS: aura, six seven');
        $uno = self::post('uno', 'Eva', "#+SIGUE: ana/primero\n#+PALABRA: AURA", '2026-12-29T12:00:00+00:00');
        $dos = self::post('dos', 'Leo', "#+SIGUE: ana/primero\n#+PALABRA: aura", '2026-12-29T13:00:00+00:00');
        $otra = self::post('otra', 'Leo', "#+SIGUE: ana/primero\n#+PALABRA: npc", '2026-12-29T14:00:00+00:00');
        $ajeno = self::post('ajeno', 'Leo', "#+SIGUE: eva/primero\n#+PALABRA: six seven");

        $buscador = $this->buscador([$dos, $primero, $uno, $otra, $ajeno], $primero);
        $eslabones = await($buscador($primero));

        self::assertSame(['aura', 'six seven', 'npc'], array_column($eslabones->palabras, 'palabra'));
        self::assertSame([[$uno, $dos], [], [$otra]], array_column($eslabones->palabras, 'posts'));
        self::assertSame(['six seven'], array_column(await($buscador->libres()), 'palabra'));
        self::assertSame($primero, await($buscador($uno))->anterior);
    }

    public function test_un_anterior_quemado_no_ensena_nada(): void
    {
        $quemado = self::post('primero', 'Ana', '#+PALABRAS: secreto')->cenizas();
        $hijo = self::post('uno', 'Eva', "#+SIGUE: ana/primero\n#+PALABRA: aura");

        $eslabones = await($this->buscador([$hijo], $quemado)($hijo));
        $pie = CadenaHtml::pie($eslabones, $hijo, 'es');

        self::assertNull($eslabones->anterior);
        self::assertStringContainsString('ya no está', $pie);
        self::assertStringNotContainsString('secreto', $pie);
    }

    public function test_todo_sale_escapado(): void
    {
        $malo = '<img src=x onerror=alert(1)>';
        $post = self::post('a', 'Ana', '#+PALABRAS: "><b>' . "\n#+SIGUE: eva/e\n#+PALABRA: <script>");
        $anterior = self::post('e', $malo, '', titulo: $malo);
        $pie = CadenaHtml::pie(new Eslabones($anterior, [['palabra' => '"><b>', 'posts' => [$anterior]]]), $post, 'es');

        self::assertStringNotContainsString('<img', $pie);
        self::assertStringNotContainsString('"><b>', $pie);
        self::assertStringNotContainsString('<b><script>', $pie);
        self::assertStringContainsString('&lt;img', $pie);
    }

    public function test_un_post_suelto_no_tiene_pie(): void
    {
        self::assertSame('', CadenaHtml::pie(new Eslabones(null, []), self::post('a', 'Ana', 'hola'), 'es'));
    }

    private static function post(string $slug, string $autor, string $org, string $cuando = '2026-12-29T11:00:00+00:00', ?string $titulo = null): Post
    {
        return Post::fromPrimitives(
            sprintf('00000000-0000-4000-8000-%012x', crc32($autor . $slug)),
            $titulo ?? "Titulo {$slug}",
            '<p></p>',
            $autor,
            $cuando,
            $org,
            $slug,
        );
    }

    private function buscador(array $todos, Post $anterior): FindCadena
    {
        $posts = $this->createStub(PostRepository::class);
        $posts->method('findByAuthorAndSlug')->willReturn(resolve($anterior));
        $deCadena = $this->createStub(PostsDeCadena::class);
        $deCadena->method('findDeCadena')->willReturn(resolve($todos));

        return new FindCadena($posts, $deCadena);
    }
}
