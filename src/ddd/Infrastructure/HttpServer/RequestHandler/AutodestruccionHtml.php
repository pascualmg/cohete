<?php

declare(strict_types=1);

namespace pascualmg\cohete\ddd\Infrastructure\HttpServer\RequestHandler;

use pascualmg\cohete\ddd\Domain\Entity\Post\Post;
use React\Http\Message\Response;

/** Lo que se ve de un post con mecha: la cuenta atrás mientras vive y las cenizas cuando ya no. */
final class AutodestruccionHtml
{
    /** Vacío si el post no se autodestruye. Los segundos los da el servidor: el reloj del lector da igual. */
    public static function cuentaAtras(Post $post, string $lang): string
    {
        $mecha = $post->autodestruccion();
        if ($mecha === null) {
            return '';
        }
        $quedan = max(0, $mecha->cuando->getTimestamp() - time());
        $texto = $lang === 'en' ? 'This message will self-destruct in' : 'Este mensaje se autodestruirá en';

        return <<<HTML
        <style>
            .mecha { margin: 1.5rem 0; padding: 1rem 1.25rem; border: 1px solid var(--err); border-radius: 8px; background: var(--bg2); text-align: center; }
            .mecha p { margin: 0 0 .35rem; color: var(--base); }
            .mecha time { display: block; font: 700 clamp(1.6rem, 8vw, 2.6rem)/1.1 ui-monospace, monospace; color: var(--war); font-variant-numeric: tabular-nums; }
            .mecha.ya time { color: var(--err); }
            @keyframes mecha-fuera { 30% { transform: translate(-6px, 4px); filter: brightness(2.5) blur(1px); } 60% { transform: translate(6px, -4px); } to { opacity: 0; transform: scale(1.06); filter: blur(14px); } }
            .mecha-boom { animation: mecha-fuera 1s ease-in forwards; }
            @media (prefers-reduced-motion: reduce) { .mecha-boom { animation-duration: .01s; } }
        </style>
        <aside class="mecha" id="mecha" data-quedan="{$quedan}"><p>💣 {$texto}</p><time role="timer">…</time></aside>
        <script>
        (function () {
            var caja = document.getElementById('mecha'), reloj = caja.querySelector('time');
            var fin = Date.now() + Number(caja.dataset.quedan) * 1000, tic;
            function dos(n) { return String(n).padStart(2, '0'); }
            function pinta() {
                var s = Math.max(0, Math.ceil((fin - Date.now()) / 1000)), d = Math.floor(s / 86400);
                reloj.textContent = (d ? d + 'd ' : '') + dos(Math.floor(s % 86400 / 3600)) + ':' + dos(Math.floor(s % 3600 / 60)) + ':' + dos(s % 60);
                caja.classList.toggle('ya', s <= 60);
                if (s > 0) return;
                clearInterval(tic);
                document.querySelector('article').classList.add('mecha-boom');
                setTimeout(function () { location.reload(); }, 1300);
            }
            tic = setInterval(pinta, 250);
            pinta();
        })();
        </script>
HTML;
    }

    /** 410: existió y ya no está. Los buscadores lo quitan antes que con un 404. */
    public static function cenizas(string $lang): Response
    {
        [$titulo, $pie, $volver] = $lang === 'en'
            ? ['This message has self-destructed', 'You are late. It was good, too.', 'Back to the blog']
            : ['Este mensaje se ha autodestruido', 'Has llegado tarde. Y mira que era bueno.', 'Volver al blog'];

        return new Response(410, [
            'Content-Type' => 'text/html; charset=utf-8',
            'Cache-Control' => 'no-store',
            'X-Robots-Tag' => 'noindex',
        ], <<<HTML
<!DOCTYPE html>
<html lang="{$lang}">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>{$titulo}</title>
<style>
body { margin: 0; min-height: 100vh; display: grid; place-items: center; background: #100a14; color: #b2b2b2; font: 1rem/1.6 system-ui, sans-serif; text-align: center; }
main { padding: 2rem; } h1 { color: #dc752f; font-size: clamp(1.4rem, 6vw, 2.2rem); line-height: 1.2; margin: 1rem 0 .5rem; }
.bum { font-size: 5rem; line-height: 1; } a { color: #4f97d7; }
</style>
</head>
<body><main><div class="bum" aria-hidden="true">💥</div><h1>{$titulo}</h1><p>{$pie}</p><p><a href="/blog">{$volver}</a></p></main></body>
</html>
HTML);
    }
}
