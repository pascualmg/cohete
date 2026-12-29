<?php

declare(strict_types=1);

namespace pascualmg\cohete\ddd\Infrastructure\HttpServer\RequestHandler;

use pascualmg\cohete\ddd\Domain\Entity\Post\Post;

/** Lo que hay en lugar del texto de un post sellado: el aviso y el botón que gasta la vista. */
final class UnaVezHtml
{
    public static function puerta(Post $post, string $lang): string
    {
        $quedan = max(0, $post->vistas() - $post->vistasGastadas);
        $id = htmlspecialchars((string)$post->id, ENT_QUOTES, 'UTF-8');
        if ($lang === 'en') {
            $aviso = $quedan === 1 ? 'This post can be seen <b>one more time</b>. If you open it, nobody else will.'
                : "This post can be seen <b>{$quedan} more times</b>.";
            $boton = $quedan === 1 ? 'See it once' : 'See it';
        } else {
            $aviso = $quedan === 1 ? 'Este post se puede ver <b>una vez más</b>. Si lo abres tú, nadie más lo verá.'
                : "Este post se puede ver <b>{$quedan} veces más</b>.";
            $boton = $quedan === 1 ? 'Ver una vez' : 'Verlo';
        }

        return <<<HTML
<aside class="una-vez" data-id="{$id}">
    <style>
        .una-vez { padding: 2rem 1.25rem; border: 2px dashed var(--func); border-radius: 12px; background: var(--bg2); text-align: center; }
        .una-vez .candado { font-size: 3rem; line-height: 1; }
        .una-vez button { min-height: 48px; padding: .75rem 2rem; border: 0; border-radius: 999px; background: var(--func); color: var(--bg1); font-family: inherit; font-weight: 700; font-size: 1.1rem; cursor: pointer; }
        .una-vez button:disabled { opacity: .5; }
        .una-vez button:focus-visible { outline: 2px solid var(--keyword); outline-offset: 3px; }
        .despues-de-ver { margin-top: 2rem; padding-top: .75rem; border-top: 1px dashed var(--border); color: var(--war); font-size: .9rem; }
    </style>
    <div class="candado" aria-hidden="true">🔒</div>
    <p>{$aviso}</p>
    <button type="button">{$boton}</button>
    <p role="status"></p>
</aside>
<script>
(function () {
    var caja = document.querySelector('.una-vez'), boton = caja.querySelector('button'), aviso = caja.querySelector('[role=status]');
    var en = document.documentElement.lang === 'en';
    boton.addEventListener('click', function () {
        boton.disabled = true;
        aviso.textContent = '';
        fetch('/post/' + caja.dataset.id + '/ver', {method: 'POST'}).then(function (r) {
            if (r.status === 410) { location.reload(); return; }
            if (!r.ok) throw new Error();
            return r.json().then(function (d) {
                var texto = document.createElement('div'), nota = document.createElement('p');
                texto.innerHTML = d.html; // ya viene por la lista blanca del servidor
                nota.className = 'despues-de-ver';
                nota.textContent = d.quedan ? (en ? 'Views left: ' : 'Vistas que quedan: ') + d.quedan
                    : (en ? 'That was the last view. If you leave this page, it is gone.' : 'Era la última vista. Si sales de esta página, ya no vuelve.');
                caja.replaceWith(texto, nota);
            });
        }).catch(function () {
            boton.disabled = false;
            aviso.textContent = en ? 'It did not work. Try again.' : 'No ha salido. Prueba otra vez.';
        });
    });
})();
</script>
HTML;
    }
}
