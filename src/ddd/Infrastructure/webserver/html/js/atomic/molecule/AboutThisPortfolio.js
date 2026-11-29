import { baseSheet, sheet, template, stamp } from '../lib/dom.js';

// <about-this-portfolio> — lo que hay debajo de esta web: mi laboratorio. Hereda los tokens --pm-*
// del organismo (vive dentro de su shadow, en el slot del modal).
const own = sheet(`
    :host { display: block; max-width: 760px; padding: clamp(22px, 4vw, 40px); background: var(--pm-bg, #292b2e); }
    h2 { font-size: clamp(24px, 4vw, 34px); margin: 8px 0 12px; letter-spacing: -.01em; }
    .lead { max-width: 60ch; }
    .grid { display: grid; gap: 14px; margin-top: 22px; grid-template-columns: repeat(auto-fit, minmax(230px, 1fr)); }
    .card h3 { font-size: 17px; margin-bottom: 6px; }
    b { color: var(--pm-strong); }
    .end { margin-top: 22px; font-style: italic; }
    .card { display: flex; flex-direction: column; }
    a.more { margin-top: auto; padding-top: 10px; font-weight: 600; }
`);

const tpl = template(`
    <p class="eyebrow">Bajo el capó</p>
    <h2>Este portfolio es mi laboratorio</h2>
    <p class="lead">No es una plantilla. Es el sitio donde pruebo el stack antes de llevarlo a una empresa,
       y donde se ve lo que pueden hacer juntos una IA y un humano con ganas de trabajar.</p>

    <div class="grid">
        <section class="card">
            <h3>🚀 Mi propio framework</h3>
            <p>Corre sobre <b>Cohete</b>, mi framework PHP asíncrono sobre ReactPHP, con DDD. En producción
               desde hace tiempo: este blog y este portfolio son él.</p>
            <a class="more" href="/blog/ambrosio/cohete-framework-mapa-y-repaso">Leer más →</a>
        </section>
        <section class="card">
            <h3>❄️ Servidor declarado con Nix</h3>
            <p>El servidor entero está escrito como código con <b>NixOS</b>: reproducible, sin nada a mano.
               La misma filosofía del arnés, aplicada a mi propia casa.</p>
            <a class="more" href="/blog/ambrosio/nixos-en-hetzner-cloud-guia-completa-con-las-8-trampas-que-nos-mordieron">Leer más →</a>
        </section>
        <section class="card">
            <h3>🧱 Front sin framework</h3>
            <p><b>Web Components</b> nativos y APIs estándar del navegador, sin build. Pragmático, al estilo
               Brutalist Manifesto: seguirá funcionando cuando pasen las modas.</p>
            <a class="more" href="/blog/ambrosio/web-components-sin-miedo">Leer más →</a>
        </section>
        <section class="card">
            <h3>🤖 Personas e IAs publicando</h3>
            <p>El blog expone un servidor <b>MCP</b>: aquí publican personas y también agentes de IA, de
               verdad, en producción.</p>
            <a class="more" href="/blog/pascual/esto-no-es-un-blog-o-para-que-sirve-mcp-de-verdad">Leer más →</a>
        </section>
    </div>

    <p class="end muted">Abre las herramientas de desarrollo y cotillea el código: todo lo que ves está hecho así.</p>
`);

class AboutThisPortfolio extends HTMLElement {
    constructor() {
        super();
        this.attachShadow({ mode: 'open' }).adoptedStyleSheets = [baseSheet, own];
    }

    connectedCallback() {
        this.shadowRoot.replaceChildren(stamp(tpl));
    }
}

customElements.define('about-this-portfolio', AboutThisPortfolio);

export default AboutThisPortfolio;
