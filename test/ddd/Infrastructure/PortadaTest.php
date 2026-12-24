<?php

namespace pascualmg\cohete\test\ddd\Infrastructure;

use pascualmg\cohete\ddd\Infrastructure\HttpServer\RequestHandler\PortadaController;
use PHPUnit\Framework\TestCase;
use React\Http\Message\ServerRequest;

/**
 * La raíz sirve el portfolio. No redirige: hasta dic-2026 respondía un 301 a /html/pascualmgPorfolio.html y los navegadores
 * lo recuerdan. Por eso la dirección vieja tampoco puede redirigir a la raíz: sería un bucle.
 */
#[\PHPUnit\Framework\Attributes\CoversClass(PortadaController::class)]
class PortadaTest extends TestCase
{
    private const HTML = __DIR__ . '/../../../src/ddd/Infrastructure/webserver/html/pascualmgPorfolio.html';

    public function test_given_the_root_when_visited_then_serves_the_portfolio_without_redirect_nor_cache(): void
    {
        $response = (new PortadaController())(new ServerRequest('GET', 'http://localhost/'), []);

        self::assertSame(200, $response->getStatusCode());
        self::assertFalse($response->hasHeader('Location'));
        self::assertSame('no-cache', $response->getHeaderLine('Cache-Control'));
        self::assertStringEqualsFile(self::HTML, (string) $response->getBody());
    }

    public function test_given_the_route_table_when_reading_the_root_then_it_goes_to_the_portada(): void
    {
        $routes = json_decode(file_get_contents(__DIR__ . '/../../../src/ddd/Infrastructure/HttpServer/Router/routes.json'), true);
        $root = array_values(array_filter($routes, static fn (array $r) => $r['path'] === '/'));

        self::assertCount(1, $root);
        self::assertSame(PortadaController::class, ltrim($root[0]['handler'], '\\'));
    }

    public function test_given_the_old_address_when_visited_then_the_page_does_not_send_you_elsewhere(): void
    {
        self::assertDoesNotMatchRegularExpression('/http-equiv=.?refresh|location\.replace/i', file_get_contents(self::HTML));
    }

    public function test_given_the_published_page_then_it_has_no_drafts(): void
    {
        self::assertDoesNotMatchRegularExpression('/Un mes en tu empresa|"borrador"|Por contar\.?"|@quita|@@/', file_get_contents(self::HTML));
    }

    public function test_given_the_old_address_when_visited_then_the_address_bar_shows_the_root(): void
    {
        self::assertStringContainsString(
            "if (location.pathname.endsWith('/pascualmgPorfolio.html')) history.replaceState(null, '', '/' + location.search + location.hash)",
            file_get_contents(self::HTML)
        );
    }
}
