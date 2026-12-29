<?php

declare(strict_types=1);

namespace pascualmg\cohete\ddd\Infrastructure\HttpServer\RequestHandler;

use pascualmg\cohete\ddd\Application\Post\Eslabones;
use pascualmg\cohete\ddd\Domain\Entity\Author\ValueObject\AuthorSlug;
use pascualmg\cohete\ddd\Domain\Entity\Post\Post;

/** El pie de un post encadenado. Palabras, títulos y nombres los escribe cualquiera: todo escapado. */
final class CadenaHtml
{
    private const TEXTOS = [
        'es' => [
            'titulo' => 'La cadena', 'viene' => 'Viene de', 'cogio' => 'cogió', 'perdido' => 'Viene de un post que ya no está.',
            'invita' => 'Coge una palabra y escribe el siguiente.', 'libre' => 'libre',
            'escribes' => 'Sigues con', 'nombre' => 'Tu nombre', 'clave' => 'Tu clave (vacía si es la primera vez)',
            'tit' => 'Título', 'texto' => 'Explica la situación y reflexiona', 'dejas' => 'Palabras que dejas (con comas)',
            'publicar' => 'Publicar', 'cancelar' => 'Cancelar',
        ],
        'en' => [
            'titulo' => 'The chain', 'viene' => 'Follows', 'cogio' => 'took', 'perdido' => 'It follows a post that is gone.',
            'invita' => 'Pick a word and write the next one.', 'libre' => 'free',
            'escribes' => 'You continue with', 'nombre' => 'Your name', 'clave' => 'Your key (empty if first time)',
            'tit' => 'Title', 'texto' => 'Tell the situation and think about it', 'dejas' => 'Words you leave (comma separated)',
            'publicar' => 'Publish', 'cancelar' => 'Cancel',
        ],
    ];

    /** Vacío si el post no tiene nada que ver con ninguna cadena. */
    public static function pie(?Eslabones $eslabones, Post $post, string $lang): string
    {
        $cadena = $post->cadena();
        if ($eslabones === null || ($eslabones->palabras === [] && $cadena->sigueSlug === null)) {
            return '';
        }
        $t = self::TEXTOS[$lang] ?? self::TEXTOS['es'];

        $anterior = '';
        if ($cadena->sigueSlug !== null) {
            $anterior = $eslabones->anterior === null
                ? "<p class=\"viene\">{$t['perdido']}</p>"
                : "<p class=\"viene\">↑ {$t['viene']} " . self::enlace($eslabones->anterior)
                    . " · {$t['cogio']} <b>" . self::e($cadena->palabra) . '</b></p>';
        }

        $huecos = '';
        $hayLibres = false;
        foreach ($eslabones->palabras as $hueco) {
            $palabra = self::e($hueco['palabra']);
            if ($hueco['posts'] === []) {
                $hayLibres = true;
                $huecos .= "<li class=\"libre\"><button type=\"button\" data-palabra=\"{$palabra}\">{$palabra}<small>{$t['libre']}</small></button></li>";
                continue;
            }
            $seguidos = implode('', array_map(fn (Post $p): string => '<span>↳ ' . self::enlace($p) . '</span>', $hueco['posts']));
            $huecos .= "<li class=\"cogida\"><button type=\"button\" data-palabra=\"{$palabra}\">{$palabra}<small>+</small></button>{$seguidos}</li>";
        }
        $invita = $hayLibres ? "<p>{$t['invita']}</p>" : '';
        $lista = $huecos === '' ? '' : "{$invita}<ul>{$huecos}</ul>";

        $autor = self::e((string) AuthorSlug::from((string) $post->author));
        $slug = self::e((string) $post->slug);
        $formulario = $huecos === '' ? '' : <<<HTML
<form hidden>
    <p>{$t['escribes']} <b class="elegida"></b></p>
    <label class="quien">{$t['nombre']}<input name="nombre" maxlength="100" autocomplete="nickname"></label>
    <label class="quien">{$t['clave']}<input name="clave" type="password" autocomplete="current-password"></label>
    <label>{$t['tit']}<input name="titulo" required maxlength="200"></label>
    <label>{$t['texto']}<textarea name="texto" required maxlength="20000"></textarea></label>
    <label>{$t['dejas']}<input name="dejas" maxlength="250" placeholder="aura, six seven" autocapitalize="off"></label>
    <div><button type="submit">{$t['publicar']}</button><button type="button" class="cancelar">{$t['cancelar']}</button></div>
    <output role="status"></output>
</form>
HTML;

        return "<section class=\"cadena\" data-autor=\"{$autor}\" data-slug=\"{$slug}\"><h2>⛓ {$t['titulo']}</h2>"
            . "{$anterior}{$lista}{$formulario}</section>" . self::ESTILO . ($formulario === '' ? '' : self::GUION);
    }

    private static function enlace(Post $post): string
    {
        $url = '/blog/' . AuthorSlug::from((string) $post->author) . '/' . $post->slug;

        return '<a href="' . self::e($url) . '">' . self::e((string) $post->headline) . '</a> <em>'
            . self::e((string) $post->author) . '</em>';
    }

    private static function e(string $texto): string
    {
        return htmlspecialchars($texto, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }

    private const ESTILO = <<<'HTML'
<style>
.cadena { margin-top: 2.5rem; padding: 1.25rem; background: var(--bg2); border: 1px solid var(--border); border-radius: 12px; overflow-wrap: anywhere; }
.cadena h2 { color: var(--head2); font-size: 1.3rem; margin-bottom: .75rem; }
.cadena p { margin-bottom: .75rem; }
.cadena a { color: var(--keyword); }
.cadena em { color: var(--base-dim); font-size: .85rem; }
.cadena b { color: var(--func); }
.cadena ul { list-style: none; display: flex; flex-wrap: wrap; gap: .6rem; }
.cadena li.cogida { flex-basis: 100%; }
.cadena li span { display: block; margin: .35rem 0 0 .5rem; }
.cadena button { min-height: 44px; padding: .5rem 1.1rem; border-radius: 999px; border: 2px solid var(--func); background: transparent; color: var(--func); font-family: inherit; font-weight: 700; font-size: 1rem; cursor: pointer; }
.cadena button small { margin-left: .5rem; font-size: .7rem; font-weight: 400; color: var(--base-dim); }
.cadena .libre button { border-style: dashed; }
.cadena button[aria-pressed="true"], .cadena button[type="submit"] { background: var(--func); color: var(--bg1); border-style: solid; }
.cadena button[aria-pressed="true"] small { color: var(--bg1); }
.cadena button:focus-visible, .cadena input:focus-visible, .cadena textarea:focus-visible { outline: 2px solid var(--keyword); outline-offset: 2px; }
.cadena form { margin-top: 1.25rem; }
.cadena label[hidden] { display: none; }
.cadena label { display: block; margin-bottom: .75rem; color: var(--base-dim); font-size: .85rem; }
.cadena input, .cadena textarea { display: block; width: 100%; margin-top: .25rem; padding: .6rem .75rem; background: var(--bg1); color: var(--base); border: 1px solid var(--border); border-radius: 6px; font-family: inherit; font-size: 16px; line-height: 1.5; }
.cadena textarea { min-height: 10rem; resize: vertical; }
.cadena form div { display: flex; flex-wrap: wrap; gap: .6rem; }
.cadena .cancelar { border-color: var(--border); color: var(--base); }
.cadena output { display: block; margin-top: .75rem; color: var(--war); }
</style>
HTML;

    /** Publica por las mismas puertas que todos: /author/register si es la primera vez y /post/org con la cabecera puesta. */
    private const GUION = <<<'HTML'
<script>
(function () {
    var caja = document.querySelector('.cadena'), form = caja.querySelector('form'), aviso = form.querySelector('output');
    var PREFIJO = 'cohete_token_', palabra = '', f = form.elements;
    var en = document.documentElement.lang === 'en';
    function guardada() {
        for (var i = 0; i < localStorage.length; i++) {
            var k = localStorage.key(i);
            if (k.indexOf(PREFIJO) === 0) return localStorage.getItem(k);
        }
        return '';
    }
    function linea(t) { return t.replace(/\s+/g, ' ').trim(); }
    function nuevoSlug(titulo) {
        var base = titulo.toLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g, '')
            .replace(/[^a-z0-9]+/g, '-').replace(/^-+|-+$/g, '').slice(0, 60);
        return (base || 'eslabon') + '-' + Math.random().toString(36).slice(2, 7);
    }
    function pide(url, opciones) {
        return fetch(url, opciones).then(function (r) {
            return r.json().then(function (d) { return {ok: r.ok, estado: r.status, d: d}; });
        });
    }
    function quitaPulsados() {
        caja.querySelectorAll('[data-palabra]').forEach(function (b) { b.setAttribute('aria-pressed', 'false'); });
    }
    caja.querySelectorAll('[data-palabra]').forEach(function (boton) {
        boton.setAttribute('aria-pressed', 'false');
        boton.addEventListener('click', function () {
            quitaPulsados();
            boton.setAttribute('aria-pressed', 'true');
            palabra = boton.dataset.palabra;
            form.querySelector('.elegida').textContent = palabra;
            if (!f.clave.value) f.clave.value = guardada();
            form.querySelectorAll('.quien').forEach(function (l) { l.hidden = !!guardada(); });
            form.hidden = false;
            (guardada() ? f.titulo : f.nombre).focus({preventScroll: true});
            form.scrollIntoView({behavior: 'smooth', block: 'start'});
        });
    });
    form.querySelector('.cancelar').addEventListener('click', function () { form.hidden = true; quitaPulsados(); });

    form.addEventListener('submit', function (e) {
        e.preventDefault();
        var envio = form.querySelector('[type=submit]'), nombre = f.nombre.value.trim(), clave = f.clave.value.trim();
        if (!clave && !nombre) { aviso.textContent = en ? 'Write your name.' : 'Pon tu nombre.'; return; }
        envio.disabled = true;
        aviso.textContent = en ? 'Publishing…' : 'Publicando…';

        var conClave = clave ? Promise.resolve(clave) : pide('/author/register', {
            method: 'POST', headers: {'Content-Type': 'application/json'}, body: JSON.stringify({name: nombre})
        }).then(function (r) {
            if (r.estado === 409) throw new Error(en ? 'That name is taken: type its key.' : 'Ese nombre ya tiene dueño: pon su clave.');
            if (!r.ok) throw new Error(r.d.error || 'Error');
            localStorage.setItem(PREFIJO + nombre.toLowerCase(), r.d.token);
            f.clave.value = r.d.token;
            return r.d.token;
        });

        conClave.then(function (token) {
            var org = ['#+TITLE: ' + linea(f.titulo.value), '#+SLUG: ' + nuevoSlug(f.titulo.value),
                '#+SIGUE: ' + caja.dataset.autor + '/' + caja.dataset.slug, '#+PALABRA: ' + palabra];
            if (linea(f.dejas.value)) org.push('#+PALABRAS: ' + linea(f.dejas.value));
            return pide('/post/org', {
                method: 'POST', headers: {'Authorization': 'Bearer ' + token, 'Content-Type': 'text/plain; charset=utf-8'},
                body: org.join('\n') + '\n\n' + f.texto.value
            }).then(function (r) {
                if (!r.ok) throw new Error(r.d.error || 'Error');
                localStorage.setItem(PREFIJO + r.d.author.toLowerCase().trim(), token);
                espera('/blog/' + r.d.authorSlug + '/' + r.d.slug, 10);
            });
        }).catch(function (error) {
            aviso.textContent = error.message;
            envio.disabled = false;
        });
    });

    // El servidor contesta antes de terminar de guardar: se va cuando la página ya existe.
    function espera(url, intentos) {
        fetch(url).then(function (r) {
            if (r.ok || intentos <= 0) location.href = url;
            else setTimeout(function () { espera(url, intentos - 1); }, 400);
        });
    }
})();
</script>
HTML;
}
