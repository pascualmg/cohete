<?php

namespace pascualmg\cohete\test\ddd\Infrastructure;

use PHPUnit\Framework\Attributes\CoversNothing;
use PHPUnit\Framework\TestCase;

#[CoversNothing]
class RouteTableTest extends TestCase
{
    public function test_given_the_route_table_when_reading_it_then_every_handler_exists_and_there_is_no_test_route(): void
    {
        $routes = json_decode(
            file_get_contents(__DIR__ . '/../../../src/ddd/Infrastructure/HttpServer/Router/routes.json'),
            true,
            flags: JSON_THROW_ON_ERROR
        );

        self::assertNotEmpty($routes);
        self::assertNotContains('/test', array_column($routes, 'path'));
        foreach ($routes as $route) {
            self::assertTrue(class_exists(ltrim($route['handler'], '\\')), "{$route['method']} {$route['path']} no tiene a quién llamar");
        }
    }
}
