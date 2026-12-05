import { baseSheet, sheet, template, stamp, esc } from '../lib/dom.js';

// <featured-posts> — destacados elegidos a mano. el.items = /cv-data/destacados.json
// Cada item: { slug, authorSlug, author, headline, why }. Sin red: los datos ya vienen dados.
const own = sheet(`
    :host { display: block; }
    ol { list-style: none; margin: 0; padding: 0; display: grid; gap: 16px;
         grid-template-columns: repeat(auto-fit, minmax(min(100%, 300px), 1fr)); }
    li { display: flex; }
    a.item {
        display: flex; flex-direction: column; gap: 8px; width: 100%;
        padding: 18px 20px; border-radius: var(--pm-radius);
        background: var(--pm-surface); border: 1px solid var(--pm-border);
        color: var(--pm-text); text-decoration: none;
        transition: transform .2s ease, border-color .2s ease;
    }
    a.item:hover, a.item:focus-visible { transform: translateY(-3px); border-color: var(--pm-accent); }
    a.item:focus-visible { outline: 2px solid var(--pm-accent); outline-offset: 2px; }
    .title { color: var(--pm-strong); font-weight: 700; line-height: 1.3; font-size: 17px; }
    .why { line-height: 1.55; font-size: 15px; }
    .meta { margin-top: auto; font: 12px var(--pm-mono); color: var(--pm-muted); }
    @media (prefers-reduced-motion: reduce) { a.item { transition: none; transform: none !important; } }
`);

const tpl = template(`<ol part="list"></ol>`);

class FeaturedPosts extends HTMLElement {
    constructor() {
        super();
        this.attachShadow({ mode: 'open' }).adoptedStyleSheets = [baseSheet, own];
    }
    set items(arr) {
        const frag = stamp(tpl);
        frag.querySelector('ol').innerHTML = (Array.isArray(arr) ? arr : []).map(p => `
            <li><a class="item" part="item" href="/blog/${esc(p.authorSlug)}/${esc(p.slug)}">
                <span class="title">${esc(p.headline)}</span>
                <span class="why">${esc(p.why)}</span>
                <span class="meta">${esc(p.author)} · leer →</span>
            </a></li>`).join('');
        this.shadowRoot.replaceChildren(frag);
    }
}

customElements.define('featured-posts', FeaturedPosts);
export default FeaturedPosts;
