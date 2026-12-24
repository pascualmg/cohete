<?php

namespace pascualmg\cohete\ddd\Infrastructure\Service;

use pascualmg\cohete\ddd\Infrastructure\Service\OrgToHtmlConverter;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use React\EventLoop\Loop;

use function React\Async\await;

#[CoversClass(OrgToHtmlConverter::class)]
final class OrgToHtmlConverterTest extends TestCase
{
    /** @var string[] */
    private array $scripts = [];

    protected function tearDown(): void
    {
        foreach ($this->scripts as $script) {
            @unlink($script);
        }
    }

    private function fakePandoc(string $shellBody): string
    {
        $path = tempnam(sys_get_temp_dir(), 'fakepandoc');
        file_put_contents($path, "#!/bin/sh\n" . $shellBody . "\n");
        chmod($path, 0700);
        $this->scripts[] = $path;

        return $path;
    }

    public function test_dado_un_org_sencillo_cuando_convierte_entonces_devuelve_html(): void
    {
        // Dado
        $converter = new OrgToHtmlConverter('pandoc');

        // Cuando
        $html = await($converter->convert("* Titulo\nHola *mundo*\n"));

        // Entonces
        $this->assertStringContainsString('<h1', $html);
        $this->assertStringContainsString('<strong>mundo</strong>', $html);
    }

    public function test_dado_un_org_que_incluye_un_fichero_cuando_convierte_entonces_el_fichero_no_sale(): void
    {
        // Dado
        $fichero = tempnam(sys_get_temp_dir(), "ajeno");
        $this->scripts[] = $fichero;
        file_put_contents($fichero, "TEXTO-QUE-NO-DEBE-SALIR\n");

        // Cuando
        $html = await((new OrgToHtmlConverter("pandoc"))->convert("Hola\n\n#+INCLUDE: \"$fichero\"\n\nAdiós\n"));

        // Entonces
        $this->assertStringNotContainsString("TEXTO-QUE-NO-DEBE-SALIR", $html);
        $this->assertStringContainsString("Hola", $html);
        $this->assertStringContainsString("Adiós", $html);
    }

    public function test_dado_un_pandoc_lento_cuando_convierte_entonces_el_loop_no_se_bloquea(): void
    {
        // Dado
        $converter = new OrgToHtmlConverter($this->fakePandoc('cat >/dev/null; sleep 1; echo "<p>ok</p>"'));
        $ticks = 0;
        $timer = Loop::addPeriodicTimer(0.05, function () use (&$ticks): void {
            $ticks++;
        });

        // Cuando
        $html = await($converter->convert('* x'));
        Loop::cancelTimer($timer);

        // Entonces
        $this->assertStringContainsString('<p>ok</p>', $html);
        $this->assertGreaterThan(5, $ticks, 'El timer del loop debia seguir disparando durante la conversion');
    }

    public function test_dado_un_pandoc_que_no_responde_cuando_pasa_el_timeout_entonces_rechaza_y_mata_el_proceso(): void
    {
        // Dado
        $converter = new OrgToHtmlConverter($this->fakePandoc('sleep 30'), 0.3);
        $start = microtime(true);

        // Cuando
        try {
            await($converter->convert('* x'));
            $this->fail('Debia rechazar por timeout');
        } catch (\RuntimeException $e) {
            // Entonces
            $this->assertStringContainsString('timed out', $e->getMessage());
            $this->assertLessThan(5, microtime(true) - $start);
        }
    }

    public function test_dado_un_pandoc_que_falla_cuando_convierte_entonces_rechaza_con_el_stderr(): void
    {
        // Dado
        $converter = new OrgToHtmlConverter($this->fakePandoc('cat >/dev/null; echo "boom de pandoc" >&2; exit 3'));

        // Cuando
        try {
            await($converter->convert('* x'));
            $this->fail('Debia rechazar por exit != 0');
        } catch (\RuntimeException $e) {
            // Entonces
            $this->assertStringContainsString('exit 3', $e->getMessage());
            $this->assertStringContainsString('boom de pandoc', $e->getMessage());
        }
    }
}
