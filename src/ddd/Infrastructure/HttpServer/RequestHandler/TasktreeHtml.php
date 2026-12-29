<?php

declare(strict_types=1);

namespace pascualmg\cohete\ddd\Infrastructure\HttpServer\RequestHandler;

/**
 * Un bloque #+begin_src tasktree con una lista en org o markdown se convierte en un árbol que se puede tocar,
 * con memoria (en el navegador de quien lee), línea de tiempo y sus eventos a la vista.
 * Sin JavaScript queda la lista tal cual. El texto entra como texto, nunca como HTML.
 */
final class TasktreeHtml
{
    /** Vacío si el post no lleva ningún árbol: los demás no cargan nada. */
    public static function guion(string $body, string $lang): string
    {
        if (preg_match('/<pre class="(?:[^"]* )?tasktree[ "]/', $body) !== 1) {
            return '';
        }

        return self::ESTILO . str_replace('__EN__', $lang === 'en' ? 'true' : 'false', self::GUION);
    }

    private const ESTILO = <<<'HTML'
<style>
.arbol-vivo { margin: 1.5rem 0; padding: 1rem; background: var(--bg2); border: 1px solid var(--border); border-radius: 12px; overflow-wrap: anywhere;
  --pm-surface: var(--bg2); --pm-fill: var(--bg1); --pm-text: var(--base); --pm-strong: var(--base); --pm-muted: var(--base-dim); --pm-border: var(--border); --pm-accent: var(--keyword); }
.arbol-vivo h4 { margin: 1.25rem 0 .25rem; color: var(--head2); font-size: 1rem; }
.arbol-vivo output { display: block; min-height: 3em; padding: .6rem .75rem; background: var(--bg1); border-radius: 8px; font: .8rem/1.5 monospace; color: var(--base-dim); white-space: pre-wrap; }
</style>
HTML;

    private const GUION = <<<'HTML'
<script type="module">
const en = __EN__;
const bloques = [...document.querySelectorAll('.content pre.tasktree')];
await import('https://cdn.jsdelivr.net/gh/pascualmg/web-components@v0.13.0/src/pm-hilo.js');
bloques.forEach((pre, i) => {
    const pon = (etiqueta, atributos = {}, texto = '') => {
        const n = document.createElement(etiqueta);
        for (const [k, v] of Object.entries(atributos)) n.setAttribute(k, v);
        n.textContent = texto;
        return n;
    };
    const caja = pon('div', {class: 'arbol-vivo'});
    const hilo = pon('pm-hilo', {memoria: location.pathname + '#hilo-' + (i + 1), compacto: '', barra: '', editable: ''});
    const oido = pon('output', {}, en ? 'Touch something.' : 'Toca algo.');
    // Solo el texto: la página cuelga sus botones de los <pre>.
    hilo.append(pon('pre', {}, (pre.querySelector('code') || pre).textContent));
    caja.append(hilo, pon('h4', {}, en ? 'What another program hears' : 'Lo que oye otro programa'), oido);
    hilo.addEventListener('muta', e => { oido.textContent = JSON.stringify(e.detail, null, 1); });
    // Un toque tacha y otro lo devuelve: para una lista, recorrer los cinco estados es demasiado.
    hilo.addEventListener('click', e => {
        const ruta = e.composedPath(), marca = ruta.find(n => n.matches?.('button.e'));
        if (!marca) return;
        e.stopPropagation();
        const id = ruta.find(n => n.dataset?.id).dataset.id;
        hilo.cambia(id, {estado: ['hecho', 'ok'].includes(hilo.tarea(id).estado) ? 'pendiente' : 'hecho'}, {por: 'persona'});
    }, true);
    (pre.closest('.pm-code') || pre).replaceWith(caja);
});
</script>
HTML;
}
