import { baseSheet, sheet, template, stamp } from '../lib/dom.js';

// <recruiter-corner> — boton flotante "¿Eres recruiter?" que abre una mini-landing encima del
// portfolio: lo esencial en 30 segundos (que hago, como trabajo, modalidad, contacto).
// Enlace directo: https://pascualmg.dev/#reclutadores (se abre solo al cargar).
// Hereda los tokens --pm-* del organismo, asi que tiene la misma estetica que el portfolio.
const own = sheet(`
    :host { display: contents; }
    .fab {
        position: fixed; right: 18px; bottom: 18px; z-index: 900;
        display: inline-flex; align-items: center; gap: 8px;
        padding: 12px 18px; border-radius: 999px; border: 0; cursor: pointer;
        font: 700 14px var(--pm-font);
        color: var(--pm-on-accent);
        background: linear-gradient(135deg, var(--pm-accent), var(--pm-pop));
        box-shadow: 0 8px 28px color-mix(in srgb, var(--pm-pop) 45%, transparent);
        animation: pulse 3s ease-in-out infinite;
    }
    .fab:hover { transform: translateY(-2px); }
    @keyframes pulse {
        0%, 100% { box-shadow: 0 8px 28px color-mix(in srgb, var(--pm-pop) 35%, transparent); }
        50% { box-shadow: 0 8px 38px color-mix(in srgb, var(--pm-pop) 70%, transparent); }
    }
    @media (prefers-reduced-motion: reduce) { .fab { animation: none; } }

    .overlay {
        position: fixed; inset: 0; z-index: 1000;
        display: none; align-items: flex-start; justify-content: center;
        padding: 24px 16px; overflow-y: auto;
        background: color-mix(in srgb, #000 70%, transparent);
        backdrop-filter: blur(6px);
    }
    .overlay.open { display: flex; }
    .panel {
        position: relative; width: min(720px, 100%);
        background: var(--pm-bg); border: 1px solid var(--pm-border);
        border-radius: var(--pm-radius); padding: clamp(22px, 4vw, 40px);
    }
    .close {
        position: absolute; top: 12px; right: 12px;
        width: 38px; height: 38px; border-radius: 50%; border: 1px solid var(--pm-border);
        background: var(--pm-surface); color: var(--pm-strong); font-size: 20px; cursor: pointer;
    }
    h2 { font-size: clamp(24px, 4vw, 34px); margin: 8px 0 10px; letter-spacing: -.01em; }
    .lead { max-width: 58ch; }
    .grid { display: grid; gap: 14px; margin-top: 22px; grid-template-columns: repeat(auto-fit, minmax(240px, 1fr)); }
    .card h3 { font-size: 17px; margin-bottom: 6px; }
    .card p + p { margin-top: 6px; }
    a.more { display: inline-block; margin-top: 8px; font-weight: 600; }
    b { color: var(--pm-strong); }
    .audit {
        margin-top: 14px; border-color: var(--pm-pop);
        background: radial-gradient(120% 90% at 100% 0%, color-mix(in srgb, var(--pm-pop) 18%, transparent), transparent 60%), var(--pm-surface);
    }
    .ctas { display: flex; flex-wrap: wrap; gap: 10px; margin-top: 24px; }
    .panel > .eyebrow { padding-right: 48px; }
    .quick { display: flex; flex-wrap: wrap; gap: 10px; margin-top: 18px; }
`);

const tpl = template(`
    <button class="fab" type="button" aria-haspopup="dialog">👋 ¿Eres recruiter?</button>
    <div class="overlay" role="dialog" aria-modal="true" aria-label="Para reclutadores">
        <article class="panel">
            <button class="close" type="button" aria-label="Cerrar">×</button>
            <p class="eyebrow">Para reclutadores · lo esencial en 30 segundos</p>
            <h2>Hola. Esto es lo que necesitas saber.</h2>
            <p class="lead"><b>AI Full Stack Senior Developer</b> (PHP/Symfony, DDD, JS) con más de 13 años de oficio, <b>diez de ellos en PcComponentes</b>,
               hoy <b>Team Lead</b>. Saco tareas, lidero técnicamente y traigo <b>mi propia metodología
               y mis propias herramientas</b> para que el equipo entero rinda más. Disfruto igual
               domando un legacy que arrancando un <b>greenfield</b> desde cero.</p>

            <nav class="quick" aria-label="Accesos rápidos">
                <a class="btn primary" href="/cv" target="_blank" rel="noopener">📄 Mi CV (PDF)</a>
                <a class="btn" href="#trayectoria" data-goto="trayectoria">🧭 Mi trayectoria</a>
                <a class="btn" href="#construido" data-goto="construido">🛠️ Lo que he construido</a>
            </nav>

            <div class="grid">
                <section class="card">
                    <h3>🚀 Qué aporto</h3>
                    <p><b>Liderazgo técnico</b> con las manos en el código: diseño, reviso y también saco
                       tareas. DDD, tests primero y el lenguaje de negocio llevado hasta el código.</p>
                    <p>Una metodología para trabajar con <b>IA con red debajo</b>: arnés de pruebas de punta
                       a punta (Gherkin, Behat, Playwright), sea legacy o greenfield. Y <b>formo al equipo</b>
                       en ella: el mismo equipo llega a mucho más.</p>
                    <a class="more" href="/blog/pascual/autonix-un-comando-todo-el-legacy-cero-demonios">Leer más →</a>
                </section>
                <section class="card">
                    <h3>🛠️ Cómo trabajo</h3>
                    <p>Linux y <b>Nix</b> en todas mis máquinas: entornos reproducibles, nada a mano.
                       Tests primero, código simple y criterio antes que moda.</p>
                    <p>Programo por gusto desde que hice la comunión. Sigue siendo mi hobby.</p>
                    <a class="more" href="/blog/pascual/nix-sin-dolor-que-va-donde-y-por-que">Leer más →</a>
                </section>
                <section class="card">
                    <h3>🏠 Modalidad</h3>
                    <p><b>Híbrido flexible</b>: poder elegir qué días voy a la oficina y cuáles trabajo
                       desde casa. O <b>remoto completo</b>.</p>
                    <p class="muted">Desde Murcia (España).</p>
                </section>
            </div>

            <section class="card audit">
                <h3>🔎 Y si tu legacy da miedo</h3>
                <p>También hago <b>auditorías</b>: reviso el sistema y te digo qué arnés necesita para que
                   tu equipo (y la IA) puedan trabajar sobre él sin miedo.</p>
                    <a class="more" href="/blog/pascual/autonix-un-comando-todo-el-legacy-cero-demonios">Leer más →</a>
            </section>

            <nav class="ctas">
                <a class="btn primary" href="mailto:info@pascualmg.dev?subject=Hablemos">Escríbeme</a>
                <a class="btn" href="https://www.linkedin.com/in/pascual-mu%C3%B1oz-gali%C3%A1n-7b4b3896/" target="_blank" rel="noopener">LinkedIn</a>
                <a class="btn" href="/cv" target="_blank" rel="noopener">CV</a>
                <a class="btn" href="/blog/pascual/autonix-un-comando-todo-el-legacy-cero-demonios">La metodología</a>
            </nav>
        </article>
    </div>
`);

const HASH = '#reclutadores';

class RecruiterCorner extends HTMLElement {
    constructor() {
        super();
        this.attachShadow({ mode: 'open' }).adoptedStyleSheets = [baseSheet, own];
        this.onKey = (e) => { if (e.key === 'Escape') this.close(); };
    }

    connectedCallback() {
        this.shadowRoot.replaceChildren(stamp(tpl));
        this.overlay = this.shadowRoot.querySelector('.overlay');
        this.shadowRoot.querySelector('.fab').addEventListener('click', () => this.open());
        this.shadowRoot.querySelector('.close').addEventListener('click', () => this.close());
        this.overlay.addEventListener('click', (e) => { if (e.target === this.overlay) this.close(); });
        if (location.hash === HASH) this.open();
        // El enlace "¿Recruiter?" de la barra pone #reclutadores: abrir también sin recargar.
        this.onHash = () => { if (location.hash === HASH) this.open(); };
        addEventListener('hashchange', this.onHash);
        // Accesos rápidos a secciones del portfolio: cierro el panel y bajo hasta ellas.
        this.shadowRoot.querySelectorAll('[data-goto]').forEach(a => a.addEventListener('click', (e) => {
            const target = this.getRootNode().getElementById?.(a.dataset.goto);
            if (!target) return;
            e.preventDefault();
            this.close();
            target.scrollIntoView({ behavior: 'smooth', block: 'start' });
        }));
    }

    disconnectedCallback() { document.removeEventListener('keydown', this.onKey); removeEventListener('hashchange', this.onHash); }

    open() {
        this.overlay.classList.add('open');
        document.addEventListener('keydown', this.onKey);
        if (location.hash !== HASH) history.replaceState(null, '', HASH);
        this.shadowRoot.querySelector('.close').focus();
    }

    close() {
        this.overlay.classList.remove('open');
        document.removeEventListener('keydown', this.onKey);
        if (location.hash === HASH) history.replaceState(null, '', location.pathname + location.search);
    }
}

customElements.define('recruiter-corner', RecruiterCorner);
export default RecruiterCorner;
