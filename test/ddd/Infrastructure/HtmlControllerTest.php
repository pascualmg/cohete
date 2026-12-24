<?php

namespace pascualmg\cohete\test\ddd\Infrastructure;

use pascualmg\cohete\ddd\Infrastructure\HttpServer\RequestHandler\HtmlController;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Psr\Container\ContainerInterface;
use Psr\Http\Message\ResponseInterface;
use React\Http\Message\ServerRequest;

/** /html solo entrega lo que está dentro de webserver/html. */
#[CoversClass(HtmlController::class)]
class HtmlControllerTest extends TestCase
{
    #[DataProvider('notServed')]
    public function test_given_something_that_is_not_a_public_file_when_requested_then_not_found(string $path): void
    {
        $response = $this->get($path);

        self::assertSame(404, $response->getStatusCode());
        self::assertStringNotContainsString(dirname(__DIR__, 3), (string) $response->getBody(), 'no enseña la ruta del servidor');
    }

    public static function notServed(): array
    {
        return [
            'un fichero de la aplicación' => ['/../../HttpServer/Router/routes.json'],
            'la raíz del proyecto' => ['/../../../../../composer.json'],
            'un fichero del sistema' => [str_repeat('/..', 30) . '/etc/hostname'],
            'una carpeta' => ['/cv-data'],
            'la propia carpeta pública' => ['/'],
            'algo que no existe' => ['/no-existe.html'],
            'un byte nulo' => ["/cv.html\0.png"],
        ];
    }

    #[DataProvider('served')]
    public function test_given_a_public_file_when_requested_then_it_is_served(string $path, string $type): void
    {
        $response = $this->get($path);

        self::assertSame(200, $response->getStatusCode());
        self::assertSame($type, $response->getHeaderLine('Content-Type'));
    }

    public static function served(): array
    {
        return [
            'una página' => ['/cv.html', 'text/html'],
            'un dato en una subcarpeta' => ['/cv-data/skills.json', 'application/json'],
            'subir y volver a bajar sin salir de la carpeta' => ['/cv-data/../cv.html', 'text/html'],
        ];
    }

    private function get(string $path): ResponseInterface
    {
        return (new HtmlController($this->createStub(ContainerInterface::class)))(
            new ServerRequest('GET', 'http://localhost/html'),
            ['params' => $path]
        );
    }
}
