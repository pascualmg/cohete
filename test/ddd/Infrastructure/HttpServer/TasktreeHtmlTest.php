<?php

declare(strict_types=1);

namespace pascualmg\cohete\ddd\Infrastructure\HttpServer;

use pascualmg\cohete\ddd\Domain\Service\HtmlSanitizer;
use pascualmg\cohete\ddd\Infrastructure\HttpServer\RequestHandler\TasktreeHtml;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\UsesClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(TasktreeHtml::class)]
#[UsesClass(HtmlSanitizer::class)]
class TasktreeHtmlTest extends TestCase
{
    public function test_a_post_without_a_tree_loads_nothing(): void
    {
        self::assertSame('', TasktreeHtml::guion('<pre class="src src-php"><code>tasktree</code></pre>', 'es'));
    }

    public function test_the_block_survives_the_sanitizer_and_brings_the_script(): void
    {
        $body = HtmlSanitizer::sanitize('<pre class="tasktree"><code>* La compra' . "\n" . '** Leche</code></pre>');

        self::assertStringContainsString('** Leche', $body);
        self::assertStringContainsString("import(V + p + '.js')", TasktreeHtml::guion($body, 'es'));
    }

    public function test_the_text_of_the_list_never_reaches_the_script(): void
    {
        $guion = TasktreeHtml::guion('<pre class="tasktree"><code>** &lt;/script&gt;malo</code></pre>', 'es');

        self::assertStringNotContainsString('malo', $guion);
    }
}
