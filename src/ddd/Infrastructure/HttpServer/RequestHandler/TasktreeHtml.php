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
.arbol-vivo p { margin: 1rem 0 .5rem; font-size: .85rem; color: var(--base-dim); }
.arbol-vivo > button { min-height: 44px; padding: 0 1rem; border: 1px solid var(--border); border-radius: 8px; background: transparent; color: var(--base); font: inherit; cursor: pointer; }
.arbol-vivo output { display: block; min-height: 3em; padding: .6rem .75rem; background: var(--bg1); border-radius: 8px; font: .8rem/1.5 monospace; color: var(--base-dim); white-space: pre-wrap; }
</style>
HTML;

    private const GUION = <<<'HTML'
<script type="module">
const V = 'https://cdn.jsdelivr.net/gh/pascualmg/web-components@v0.10.0/src/', en = __EN__;
const bloques = [...document.querySelectorAll('.content pre.tasktree')];
await Promise.all(['pm-tree', 'pm-timeline'].map(p => import(V + p + '.js')));
bloques.forEach((pre, i) => {
    const pon = (etiqueta, atributos = {}, texto = '') => {
        const n = document.createElement(etiqueta);
        for (const [k, v] of Object.entries(atributos)) n.setAttribute(k, v);
        n.textContent = texto;
        return n;
    };
    const id = 'arbol-' + (i + 1), clave = 'tasktree:' + location.pathname + '#' + id;
    // Una sola memoria para el árbol y lo que ha pasado, en el navegador de quien lee.
    let antes = null;
    try { antes = JSON.parse(localStorage.getItem(clave)); } catch {}
    const arbol = pon('pm-tree', {id, compacto: '', barra: '', editable: ''});
    if (antes?.estado?.nodos) {
        arbol.estado = antes.estado;
        (antes.pasado || []).forEach(s => arbol.anota(s));
    } else {
        arbol.nodos = customElements.get('pm-tree').desdeTexto(pre.textContent);
    }
    const oido = pon('output', {}, en ? 'Touch something.' : 'Toca algo.');
    const guarda = () => {
        try { localStorage.setItem(clave, JSON.stringify({estado: arbol.estado, pasado: arbol.historial.slice(-50)})); } catch {}
    };
    const cero = pon('button', {type: 'button'}, en ? 'Start over' : 'Empezar de cero');
    cero.addEventListener('click', () => { localStorage.removeItem(clave); location.reload(); });
    const caja = pon('div', {class: 'arbol-vivo'});
    caja.append(arbol, pon('p', {}, en ? 'Tap a hexagon to tick it. It is saved in this browser only.' : 'Toca un hexágono para tacharlo. Se guarda solo en este navegador.'), cero,
        pon('h4', {}, en ? 'What has happened' : 'Lo que ha pasado'), pon('pm-timeline', {de: id, max: '8'}),
        pon('h4', {}, en ? 'What another program hears' : 'Lo que oye otro programa'), oido);
    pre.replaceWith(caja);
    // Un toque tacha y otro lo devuelve: el componente recorre los cinco estados, que para una lista son demasiados.
    arbol.addEventListener('click', e => {
        const ruta = e.composedPath(), marca = ruta.find(n => n.matches?.('button.e'));
        if (!marca) return;
        e.stopPropagation();
        const id = ruta.find(n => n.dataset?.id).dataset.id, tarea = arbol.nodos.find(n => n.id === id);
        arbol.pon({id, estado: ['hecho', 'ok'].includes(tarea.estado) ? 'pendiente' : 'hecho'});
        [...arbol.shadowRoot.querySelectorAll('li')].find(l => l.dataset.id === id)?.querySelector('button.e')?.focus();
    }, true);
    ['cambio', 'datos', 'pliega'].forEach(t => arbol.addEventListener(t, () => setTimeout(guarda)));
    arbol.addEventListener('evento', e => { oido.textContent = JSON.stringify(e.detail, null, 1); });
});
</script>
HTML;
}
