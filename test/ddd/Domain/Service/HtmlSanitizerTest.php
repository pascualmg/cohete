<?php

namespace pascualmg\cohete\ddd\Domain\Service;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

#[CoversClass(HtmlSanitizer::class)]
class HtmlSanitizerTest extends TestCase
{
    public function test_img_onerror_does_not_survive(): void
    {
        $out = HtmlSanitizer::sanitize('<p>hola</p><img src=x onerror=alert(1)>');

        $this->assertStringNotContainsString('onerror', $out);
        $this->assertStringContainsString('<img src="x">', $out);
        $this->assertStringContainsString('<p>hola</p>', $out);
    }

    public function test_script_does_not_survive(): void
    {
        $out = HtmlSanitizer::sanitize('<p>a</p><script>alert(1)</script><p>b</p>');

        $this->assertStringNotContainsString('script', $out);
        $this->assertStringNotContainsString('alert', $out);
        $this->assertStringContainsString('<p>b</p>', $out);
    }

    public function test_audio_with_source_survives(): void
    {
        $out = HtmlSanitizer::sanitize('<audio controls preload="none"><source src="/media/abc" type="audio/mpeg">Tu navegador no soporta audio</audio>');

        $this->assertStringContainsString('<audio', $out);
        $this->assertStringContainsString('controls', $out);
        $this->assertStringContainsString('<source src="/media/abc" type="audio/mpeg">', $out);
    }

    public function test_video_survives(): void
    {
        $out = HtmlSanitizer::sanitize('<video controls width="640" src="https://example.com/v.mp4" style="max-width:100%"></video>');

        $this->assertStringContainsString('<video', $out);
        $this->assertStringContainsString('src="https://example.com/v.mp4"', $out);
        $this->assertStringContainsString('max-width:100%', $out);
    }

    public function test_code_blocks_tables_details_and_task_lists_survive(): void
    {
        $html = '<pre class="src src-php"><code class="sourceCode php"><span class="kw">echo</span> 1;</code></pre>'
            . '<table><thead><tr><th>a</th></tr></thead><tbody><tr><td colspan="2">b</td></tr></tbody></table>'
            . '<details open><summary>s</summary>x</details>'
            . '<ul class="task-list"><li><label><input type="checkbox" checked />hecho</label></li></ul>'
            . '<figure><img src="/media/x" alt="a" style="max-width:100%"><figcaption>c</figcaption></figure>';

        $out = HtmlSanitizer::sanitize($html);

        foreach (['<pre class="src src-php">', 'class="sourceCode php"', '<span class="kw">echo</span>', '<th>a</th>',
                     'colspan="2"', '<details open', '<summary>s</summary>', 'type="checkbox"', 'checked', '<figcaption>c</figcaption>'] as $needle) {
            $this->assertStringContainsString($needle, $out, $needle);
        }
    }

    public function test_svg_inline_survives(): void
    {
        $out = HtmlSanitizer::sanitize('<svg viewBox="0 0 10 10" role="img"><rect x="1" y="1" width="3" height="3" rx="1" fill="#fff"/><path d="M0 0L5 5"/><text x="1" y="2">hi</text></svg>');

        $this->assertStringContainsString('<svg', $out);
        $this->assertStringContainsString('<rect', $out);
        $this->assertStringContainsString('d="M0 0L5 5"', $out);
        $this->assertStringContainsString('hi', $out);
    }

    public function test_iframe_only_to_own_subdomains_https(): void
    {
        $ok = HtmlSanitizer::sanitize('<iframe src="https://prenda.pascualmg.dev/" title="t"></iframe>');
        $this->assertStringContainsString('<iframe', $ok);
        $this->assertStringContainsString('sandbox=', $ok);

        foreach (['https://evil.com/', 'http://prenda.pascualmg.dev/', 'https://pascualmg.dev/', 'https://pascualmg.dev.evil.com/', 'javascript:alert(1)'] as $src) {
            $this->assertStringNotContainsString('<iframe', HtmlSanitizer::sanitize('<iframe src="' . $src . '"></iframe>'), $src);
        }
    }

    public function test_iframe_twitch_player_with_channel_and_parent_survives(): void
    {
        $out = HtmlSanitizer::sanitize(
            '<iframe src="https://player.twitch.tv/?channel=pascualmg&amp;parent=pascualmg.dev" width="640" height="360" '
            . 'allowfullscreen frameborder="0" title="Twitch" style="max-width:100%"></iframe>'
        );

        $this->assertStringContainsString('<iframe', $out);
        $this->assertStringContainsString('src="https://player.twitch.tv/?channel=pascualmg&amp;parent=pascualmg.dev"', $out);
        foreach (['width="640"', 'height="360"', 'allowfullscreen', 'frameborder="0"', 'title="Twitch"', 'max-width:100%', 'sandbox='] as $needle) {
            $this->assertStringContainsString($needle, $out, $needle);
        }
    }

    public function test_iframe_twitch_drops_every_attribute_outside_the_list(): void
    {
        $out = HtmlSanitizer::sanitize(
            '<iframe src="https://player.twitch.tv/?channel=a&amp;parent=b" allow="camera; microphone" sandbox="allow-top-navigation" '
            . 'class="x" id="y" data-x="1" referrerpolicy="unsafe-url" onload="alert(1)" srcdoc="&lt;script&gt;alert(1)&lt;/script&gt;"></iframe>'
        );

        $this->assertStringContainsString('<iframe', $out);
        foreach (['allow=', 'allow-top-navigation', 'class=', 'id=', 'data-x', 'unsafe-url', 'onload', 'srcdoc', 'alert'] as $needle) {
            $this->assertStringNotContainsString($needle, $out, $needle);
        }
        $this->assertStringContainsString('sandbox="allow-scripts allow-same-origin allow-forms allow-popups"', $out);
    }

    /** @return array<string, array{string}> */
    public static function badIframeSrcProvider(): array
    {
        return [
            'subdominio con sufijo evil' => ['https://player.twitch.tv.evil.com/?channel=a'],
            'userinfo' => ['https://player.twitch.tv@evil.com/?channel=a'],
            'sin query (prefijo exacto con ?)' => ['https://player.twitch.tv/'],
            'sin barra' => ['https://player.twitch.tv?channel=a'],
            'puerto' => ['https://player.twitch.tv:444/?channel=a'],
            'http' => ['http://player.twitch.tv/?channel=a'],
            'javascript' => ['javascript:alert(1)'],
            'protocol relative' => ['//player.twitch.tv/?channel=a'],
            'otro dominio' => ['https://evil.com/?channel=a'],
            'otro host twitch' => ['https://www.twitch.tv/?channel=a'],
            'esquema en mayusculas' => ['HTTPS://player.twitch.tv/?channel=a'],
            'host en mayusculas' => ['https://PLAYER.twitch.tv/?channel=a'],
            'espacio delante' => [' https://player.twitch.tv/?channel=a'],
            'tab en el esquema' => ["htt\tps://player.twitch.tv/?channel=a"],
            'salto de linea delante' => ["\nhttps://player.twitch.tv/?channel=a"],
            'barra invertida' => ['https:\\\\player.twitch.tv/?channel=a'],
            'data html' => ['data:text/html,<script>alert(1)</script>'],
        ];
    }

    #[DataProvider('badIframeSrcProvider')]
    public function test_iframe_with_bad_src_is_removed(string $src): void
    {
        $out = HtmlSanitizer::sanitize('<p>antes</p><iframe src="' . htmlspecialchars($src, ENT_QUOTES) . '"></iframe><p>despues</p>');

        $this->assertStringNotContainsString('<iframe', $out, $src);
        $this->assertStringContainsString('<p>despues</p>', $out);
    }

    public function test_iframe_nested_in_twitch_iframe_does_not_survive(): void
    {
        $out = HtmlSanitizer::sanitize(
            '<iframe src="https://player.twitch.tv/?channel=a&amp;parent=b"><iframe src="https://evil.com/"></iframe>'
            . '<iframe src="https://player.twitch.tv/?channel=c&amp;parent=b"></iframe></iframe>'
        );

        $this->assertSame(1, substr_count($out, '<iframe'), $out);
        $this->assertStringNotContainsString('evil.com', $out);
    }

    public function test_iframe_twitch_inside_another_iframe_is_not_kept_as_child(): void
    {
        $out = HtmlSanitizer::sanitize('<iframe src="https://evil.com/"><iframe src="https://player.twitch.tv/?channel=a&amp;parent=b"></iframe></iframe>');

        $this->assertStringNotContainsString('<iframe', $out);
    }

    /** @return array<string, array{string}> */
    public static function attackProvider(): array
    {
        return [
            'javascript href' => ['<a href="javascript:alert(1)">x</a>'],
            'javascript href con tab' => ["<a href=\"jav\tascript:alert(1)\">x</a>"],
            'javascript href mayusculas' => ['<a href="JaVaScRiPt:alert(1)">x</a>'],
            'data html en iframe' => ['<iframe src="data:text/html,<script>alert(1)</script>"></iframe>'],
            'data html en img' => ['<img src="data:text/html;base64,PHNjcmlwdD4=">'],
            'svg onload' => ['<svg onload=alert(1)></svg>'],
            'svg script' => ['<svg><script>alert(1)</script></svg>'],
            'svg use' => ['<svg><use href="data:image/svg+xml,x"/></svg>'],
            'body onload' => ['<body onload=alert(1)>x'],
            'style tag' => ['<style>body{background:url(javascript:alert(1))}</style>x'],
            'style attr expression' => ['<p style="width:expression(alert(1))">x</p>'],
            'style attr url' => ['<p style="background:url(https://evil/x)">x</p>'],
            'style fixed overlay' => ['<p style="position:fixed;top:0">x</p>'],
            'form' => ['<form action="https://evil"><button>x</button></form>'],
            'input no checkbox' => ['<input type="text" autofocus onfocus="alert(1)">'],
            'object' => ['<object data="x.swf"></object>'],
            'embed' => ['<embed src="x.swf">'],
            'math' => ['<math><mi xlink:href="javascript:alert(1)">x</mi></math>'],
            'comentario condicional' => ['<!--[if IE]><script>alert(1)</script><![endif]-->'],
            'mXSS noscript' => ['<noscript><p title="</noscript><img src=x onerror=alert(1)>">'],
            'details ontoggle' => ['<details open ontoggle=alert(1)>x</details>'],
            'video onerror' => ['<video src=x onerror=alert(1)></video>'],
            'audio source onerror' => ['<audio controls><source src=x onerror=alert(1)></audio>'],
            'meta refresh' => ['<meta http-equiv="refresh" content="0;url=javascript:alert(1)">'],
            'base' => ['<base href="https://evil/">'],
        ];
    }

    #[DataProvider('attackProvider')]
    public function test_attack_vectors_are_neutralised(string $payload): void
    {
        $out = strtolower(HtmlSanitizer::sanitize($payload));

        foreach (['<script', 'onerror', 'onload', 'onfocus', 'ontoggle', 'javascript:', '<style', 'expression', '<form', '<object', '<embed',
                     '<meta', '<base', 'position:fixed', 'url(', '<noscript', '<math', 'data:text/html', '<use'] as $bad) {
            $this->assertStringNotContainsString($bad, $out, $bad . ' sobrevive en: ' . $out);
        }
        $this->assertStringNotContainsString('<input', $out);
    }

    public function test_links_get_noopener_when_target_blank(): void
    {
        $out = HtmlSanitizer::sanitize('<a href="https://example.com" target="_blank">x</a>');

        $this->assertStringContainsString('rel="noopener noreferrer"', $out);
        $this->assertStringContainsString('href="https://example.com"', $out);
    }

    public function test_relative_and_anchor_and_mailto_links_survive(): void
    {
        $out = HtmlSanitizer::sanitize('<a href="/blog/x/y">a</a><a href="#sec">b</a><a href="mailto:a@b.c">c</a>');

        $this->assertStringContainsString('href="/blog/x/y"', $out);
        $this->assertStringContainsString('href="#sec"', $out);
        $this->assertStringContainsString('href="mailto:a@b.c"', $out);
    }

    public function test_dom_clobbering_ids_are_dropped_but_normal_anchors_stay(): void
    {
        $out = HtmlSanitizer::sanitize('<h1 id="location">a</h1><h1 id="links">b</h1>');

        $this->assertStringNotContainsString('id="location"', $out);
        $this->assertStringContainsString('id="links"', $out);
    }

    public function test_text_with_entities_and_utf8_is_preserved(): void
    {
        $out = HtmlSanitizer::sanitize('<p>Ñandú &amp; café &lt;b&gt; 日本</p><pre>  a
  b</pre>');

        $this->assertStringContainsString('Ñandú &amp; café &lt;b&gt; 日本', $out);
        $this->assertStringContainsString("<pre>  a\n  b</pre>", $out);
    }

    public function test_empty_input(): void
    {
        $this->assertSame('', HtmlSanitizer::sanitize('  '));
    }

    public function test_is_idempotent(): void
    {
        $once = HtmlSanitizer::sanitize('<p>x <b>y</b></p><img src=a onerror=b><audio controls><source src="/m" type="audio/mpeg"></audio>');

        $this->assertSame($once, HtmlSanitizer::sanitize($once));
    }
}
