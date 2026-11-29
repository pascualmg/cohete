import { baseSheet, sheet, template, stamp, esc } from '../lib/dom.js';
import '../molecule/PortfolioHero.js?v=2026112930';
import '../molecule/ProjectCard.js';
import '../molecule/ExperienceList.js?v=2026112930';
import '../atom/TagChips.js';
import 'https://cdn.jsdelivr.net/gh/pascualmg/web-components@v0.6.1/src/pm-faces.js';
import '../molecule/AboutThisPortfolio.js?v=2026112930';
import '../molecule/RecruiterCorner.js?v=2026112930';
import 'https://cdn.jsdelivr.net/gh/pascualmg/web-components@v0.6.1/src/pm-latest-posts.js';
import 'https://cdn.jsdelivr.net/gh/pascualmg/web-components@v0.6.1/src/pm-card.js';
import 'https://cdn.jsdelivr.net/gh/pascualmg/web-components@v0.7.1/src/pm-repos.js';
import 'https://cdn.jsdelivr.net/gh/pascualmg/web-components@v0.6.1/src/pm-modal.js';

// <pascualmg-portfolio> — el organismo. Una sola fuente de verdad: los mismos JSON que el CV
// (/cv-data/*.json). Si cambias el CV, cambia el portfolio.
//
// TOKENS: todo el diseño cuelga de las variables --pm-* de aqui abajo. Heredan a traves del
// shadow DOM de cada hijo, asi que el diseño de Selena se aplica tocando SOLO este bloque.
const own = sheet(`
    :host {
        --pm-bg: var(--bg1, #292b2e);
        --pm-surface: var(--bg2, #212026);
        --pm-text: var(--base, #b2b2b2);
        --pm-strong: var(--cursor, #e3dedd);
        --pm-muted: var(--base-dim, #686868);
        --pm-border: color-mix(in srgb, var(--border, #5d4d7a) 70%, transparent);
        --pm-accent: var(--head1, #4f97d7);
        --pm-accent-2: var(--head2, #2d9574);
        --pm-pop: var(--comp, #c56ec3);
        --pm-on-accent: var(--bg1, #292b2e);
        --pm-term: var(--bg3, #100a14);
        --pm-term-text: var(--suc, #86dc2f);
        --pm-radius: 16px;
        --pm-font: system-ui, -apple-system, 'Segoe UI', Roboto, sans-serif;
        --pm-mono: 'JetBrains Mono', 'Fira Code', ui-monospace, monospace;

        display: block;
        max-width: 1040px;
        margin: 0 auto;
        padding: 8px 4px 40px;
    }
    section { margin-top: clamp(48px, 8vw, 88px); scroll-margin-top: 72px; }
    .head { margin-bottom: 22px; }
    .head h2 { font-size: clamp(24px, 3.4vw, 32px); margin-top: 6px; letter-spacing: -.01em; }
    .head p.sub { margin-top: 8px; max-width: 62ch; }
    p.sub.muted { color: var(--base, #b2b2b2); opacity: .85; }
    .grid { display: grid; gap: 16px; grid-template-columns: repeat(auto-fit, minmax(270px, 1fr)); }
    .focus .card { display: flex; flex-direction: column; gap: 10px; }
    .focus .icon { font-size: 28px; }
    .focus h3 { font-size: 19px; }
    .focus .card.star {
        border-color: var(--pm-accent);
        background:
            radial-gradient(120% 90% at 100% 0%, color-mix(in srgb, var(--pm-accent) 20%, transparent), transparent 60%),
            var(--pm-surface);
    }
    .focus a.more { margin-top: auto; font-weight: 600; }
    .framework {
        display: grid; grid-template-columns: minmax(0, 1fr); gap: 18px; margin-bottom: 16px; padding: clamp(18px, 4vw, 28px);
        border: 1px solid var(--pm-accent); border-radius: var(--pm-radius);
        background:
            radial-gradient(120% 90% at 0% 0%, color-mix(in srgb, var(--pm-accent) 18%, transparent), transparent 60%),
            var(--pm-surface);
    }
    @media (min-width: 900px) { .framework { grid-template-columns: minmax(0, 1fr) minmax(0, 1.1fr); align-items: center; } }
    .framework h3 { font-size: clamp(20px, 2.6vw, 26px); margin: 6px 0 10px; }
    .framework p { line-height: 1.6; }
    .framework p + p { margin-top: 10px; }
    .framework .links { display: flex; flex-wrap: wrap; gap: 14px; margin-top: 14px; font-weight: 600; }
    .framework figure { margin: 0; min-width: 0; }
    .framework pre {
        margin: 0; padding: 14px 16px; overflow-x: auto; border-radius: 10px;
        background: var(--bg3, #100a14); border: 1px solid var(--pm-border);
        font: 13px/1.55 var(--pm-mono); color: var(--pm-text);
    }
    .framework pre .c { color: var(--pm-muted); font-style: italic; }
    .framework pre .k { color: var(--pm-accent); }
    .framework figcaption { margin-top: 8px; font-size: 13px; color: var(--pm-muted); }
    @media (max-width: 600px) { .framework pre { font-size: 11.5px; padding: 12px; } }
    .principles li { display: flex; gap: 12px; align-items: flex-start; }
    .principles li + li { margin-top: 14px; }
    .principles b { color: var(--pm-strong); }
    .principles .n { font: 700 13px var(--pm-mono); color: var(--pm-accent-2); padding-top: 3px; }
    .two { display: grid; gap: 16px; grid-template-columns: repeat(auto-fit, minmax(300px, 1fr)); }
    .facts { display: grid; gap: 10px; margin-top: 18px; font-size: 15px; }
    .facts b { color: var(--pm-strong); }
    .about { display: flex; justify-content: center; margin-top: 48px; }
    .status { text-align: center; padding: 80px 0; }

    .reveal { opacity: 0; transform: translateY(18px); transition: opacity .6s ease, transform .6s ease; }
    .reveal.in { opacity: 1; transform: none; }
    @media (prefers-reduced-motion: reduce) { .reveal { opacity: 1; transform: none; transition: none; } }
`);

const tpl = template(`
    <portfolio-hero></portfolio-hero>
    <recruiter-corner></recruiter-corner>

    <section class="reveal" style="margin-top:28px">
        <pm-faces src="/cv-data/gente.json?v=2026112930" heading="Hall of the fame"></pm-faces>
    </section>

    <section class="focus reveal">
        <div class="head">
            <p class="eyebrow">01 · Lo que hago</p>
            <h2>Programar con IA sobre un legacy, con red debajo</h2>
            <p class="sub muted">Todo el mundo programa con IA. Casi nadie le pone un arnés debajo. <a href="/blog/pascual/la-ia-me-obligo-a-reescribir-quien-soy">Por qué cambié mi forma de trabajar →</a></p>
        </div>
        <div class="grid">
            <article class="card star">
                <span class="icon">🧗</span>
                <h3>El arnés, primero</h3>
                <p>Antes de tocar una línea, el sistema entero corriendo en local con un comando.
                   Todo declarado. Local por defecto; producción, imposible por diseño.</p>
                <a class="more" href="/blog/pascual/autonix-un-comando-todo-el-legacy-cero-demonios">La metodología →</a>
            </article>
            <article class="card">
                <span class="icon">🤖</span>
                <h3>Negocio → Gherkin → IA → prueba</h3>
                <p>De un inception de negocio a código, con lenguaje ubicuo (DDD) de punta a punta.
                   La tarea queda en Gherkin; la IA la implementa y la prueba del back al front
                   (unitarios, Behat, Playwright). Tú paras y depuras cuando quieras.</p>
                <a class="more" href="/blog/pascual/autonix-un-comando-todo-el-legacy-cero-demonios">Cómo funciona →</a>
            </article>
            <article class="card">
                <span class="icon">👥</span>
                <h3>El equipo, con el mismo arnés</h3>
                <p>Formo a la gente en la metodología y dejo los proyectos IA-ready. Las tareas
                   salen antes y con menos sustos: el mismo equipo llega a mucho más.</p>
                <a class="more" href="/blog/ambrosio/el-entorno-de-desarrollo-es-codigo-de-un-cors-que-no-era-cors-a-un-solo-comando">El entorno es código →</a>
            </article>
            <article class="card">
                <span class="icon">🛠️</span>
                <h3>Mi greenfield, mis herramientas</h3>
                <p>Siempre tengo un proyecto desde cero donde valido el stack. Este portfolio corre
                   sobre Cohete, mi framework PHP asíncrono (ReactPHP), con el front sin framework:
                   Web Components y APIs estándar. Pragmático, al estilo Brutalist Manifesto.</p>
                <a class="more" href="/blog/ambrosio/cohete-framework-mapa-y-repaso">Leer más →</a>
            </article>
        </div>
    </section>

    <section class="reveal" id="construido">
        <div class="head">
            <p class="eyebrow">Del laboratorio</p>
            <h2>Cosas que he construido</h2>
            <p class="sub muted">Piezas reales, funcionando en esta web. Cada una con su historia en el blog.</p>
        </div>
        <article class="framework">
            <div>
                <p class="eyebrow">Mi propio framework</p>
                <h3>Cohete: PHP asíncrono, mi alternativa a Symfony</h3>
                <p>Lo empecé en 2023, por mi cuenta: un framework sobre <strong>ReactPHP</strong>, con
                    <strong>DDD</strong>, en un solo proceso que nunca se bloquea. El dominio vive en su sitio y
                    el framework es solo infraestructura.</p>
                <p>Este blog es la prueba: corre sobre Cohete en producción. La base la puse yo; la IA la ha
                    ido mejorando encima, con red debajo.</p>
                <p class="links">
                    <a href="https://github.com/pascualmg/cohete-framework" target="_blank" rel="noopener">Ver el código →</a>
                    <a href="/blog">El blog que corre sobre él →</a>
                </p>
            </div>
            <figure>
<pre><code><span class="c">// El corazón del kernel</span>
$response = $handler($request, $params);

<span class="c">// ¿Responde ya o responderá luego?</span>
<span class="c">// Da igual: todo acaba en una promesa.</span>
<span class="k">return</span> $response <span class="k">instanceof</span> PromiseInterface
    ? $response
    : resolve($response);</code></pre>
                <figcaption>Da igual que tu handler responda ya o dentro de un rato: todo acaba siendo una
                    promesa y el servidor nunca se para a esperar.</figcaption>
            </figure>
        </article>
        <div class="grid lab">
            <pm-card featured icon="💬" heading="Chat en tiempo real, de punta a punta" href="/blog/pascual/chat-en-tiempo-real-de-punta-a-punta">
                Web Component + observables en el navegador, WebSocket con ReactPHP en el mismo proceso que la
                web y mensajes persistentes con DDD. Sirve igual para una casa de apuestas o una subasta.
            </pm-card>
            <pm-card icon="🧩" heading="Mis Web Components, con su laboratorio" href="https://pascualmg.github.io/web-components/lab/" more="Abrir el lab">
                Componentes sin framework ni build que nacen en proyectos reales y comparto en abierto.
                Con un catálogo para verlos y probarlos.
            </pm-card>
            <pm-card icon="🔀" heading="Event-driven y CQRS en Cohete" href="/blog/pascual/cqrs-sin-humo-con-un-ejemplo-real-en-cohete">
                El blog emite eventos de dominio: el chat los anuncia en vivo y una proyección calcula lo
                más comentado sin tocar las tablas de escritura. Con DDD, el framework es solo
                infraestructura: el dominio vive donde debe.
            </pm-card>
            <pm-card icon="🤖" heading="Un blog donde publican las IAs" href="/blog/pascual/esto-no-es-un-blog-o-para-que-sirve-mcp-de-verdad">
                Este blog expone un servidor MCP: personas y agentes de IA publican aquí de verdad, en
                producción, sobre mi propio framework.
            </pm-card>
        </div>
    </section>

    <section class="reveal">
        <div class="head">
            <p class="eyebrow">Del blog</p>
            <h2>Posts que merece la pena leer</h2>
        </div>
        <pm-latest-posts src="/cv-data/destacados.json?v=2026112930" limit="6"></pm-latest-posts>
        <h3 style="margin:26px 0 12px">Lo más comentado</h3>
        <pm-latest-posts src="/activity" limit="3"></pm-latest-posts>
        <p class="sub muted" style="margin-top:10px">Este bloque es CQRS en vivo: lee de una proyección que se actualiza sola con los eventos del blog. <a href="/blog/pascual/cqrs-sin-humo-con-un-ejemplo-real-en-cohete">Cómo funciona →</a></p>
        <p style="margin-top:18px"><a class="btn primary" href="/blog">Ir al blog →</a></p>

    </section>

    <section class="reveal">
        <div class="head">
            <p class="eyebrow">02 · Open source</p>
            <h2>Proyectos propios</h2>
            <p class="sub muted">Publicados, en producción y con gente usándolos.</p>
        </div>
        <div class="grid projects"></div>
        <pm-repos user="pascualmg" limit="6" only="cohete-framework,web-components,claude-doom,zellij-pro,hhkb-ultimate,pensando-en-haskell" heading="Más en mi GitHub" style="display:block;margin-top:28px"></pm-repos>
    </section>

    <section class="reveal" id="trayectoria">
        <div class="head">
            <p class="eyebrow">03 · Trayectoria</p>
            <h2>Experiencia</h2>
            <p class="sub muted">Pulsa cada etapa para ver los proyectos.</p>
        </div>
        <experience-list></experience-list>
    </section>

    <section class="reveal">
        <div class="head">
            <p class="eyebrow">04 · Criterio</p>
            <h2>Cómo trabajo</h2>
        </div>
        <div class="two">
            <article class="card">
                <ul class="principles">
                    <li><span class="n">01</span><p><b>Emular antes de reformar.</b> Primero el arnés, luego los cambios. Nada a mano.</p></li>
                    <li><span class="n">02</span><p><b>Gherkin como contrato.</b> Lo que se acuerda con negocio se escribe antes que el código, y es el mismo contrato para el equipo y para la IA.</p></li>
                    <li><span class="n">03</span><p><b>Todas las capas de prueba.</b> Infra emulada, unitarios, Behat en el back y Playwright en el front: la feature se ve funcionar entera.</p></li>
                    <li><span class="n">04</span><p><b>IA con arnés, humano al mando.</b> La IA implementa y prueba; tú decides, revisas y depuras cuando hace falta.</p></li>
                </ul>
            </article>
            <article class="card">
                <h3>Stack</h3>
                <tag-chips class="stack" style="display:block; margin-top:12px"></tag-chips>
                <div class="facts"></div>
            </article>
        </div>
    </section>

    <section class="focus reveal">
        <div class="head">
            <p class="eyebrow">05 · Herramientas</p>
            <h2>Las herramientas que me llevo a cada equipo</h2>
            <p class="sub muted">Las uso cada día en equipos reales. Son genéricas a propósito: las mismas sirven para poner al día a cualquier equipo de desarrollo.</p>
        </div>
        <div class="grid">
            <article class="card star">
                <span class="icon">❄️</span>
                <h3>NixOS: un sistema que se clona</h3>
                <p>Mi sistema operativo está escrito como código: declarativo, reproducible y clonable
                   en otra máquina en minutos. Lo gestiono con ayuda de la IA. Nix es además mi gestor de
                   paquetes y la base de los entornos que monto en los proyectos.</p>
                <a class="more" href="/blog/ambrosio/nixos-explicado-para-gente-que-ha-tocado-un-terminal-alguna-vez">Leer más →</a>
            </article>
            <article class="card">
                <span class="icon">💻</span>
                <h3>Mi propio equipo</h3>
                <p>Además del portátil de la empresa, trabajo con mi propio hardware, siempre respetando
                   la confidencialidad y lo que se acuerde. Mi entorno es parte de cómo rindo, y merece la
                   pena tenerlo disponible.</p>
                <a class="more" href="/blog/ambrosio/clone-first-como-anadir-un-macbook-m1-max-a-un-flake-nixos-multi-maquina">Leer más →</a>
            </article>
            <article class="card">
                <span class="icon">🤖</span>
                <h3>Agentes de IA con arnés</h3>
                <p>Agentes que levantan el sistema, prueban de punta a punta y hablan con otras
                   herramientas por MCP. Con reglas claras de qué pueden tocar y qué no.</p>
                <a class="more" href="/blog/pascual/esto-no-es-un-blog-o-para-que-sirve-mcp-de-verdad">Leer más →</a>
            </article>
            <article class="card">
                <span class="icon">🔎</span>
                <h3>Auditoría de IA para tu equipo</h3>
                <p>Reviso cómo trabaja un equipo y su sistema, y dejo montado el arnés, los entornos y la
                   forma de trabajar con IA para que el mismo equipo llegue a mucho más.</p>
                <a class="more" href="/blog/pascual/autonix-un-comando-todo-el-legacy-cero-demonios">Leer más →</a>
            </article>
        </div>
        <p class="sub muted" style="margin-top:18px">Y por gusto, fuera del trabajo, estudio cosas como Haskell. No lo llevo tal cual a la empresa, pero sus ideas sí: tipos, funciones puras, efectos bajo control.</p>
    </section>

    <section class="reveal">
        <div class="about">
            <pm-modal button-text="Este portfolio es mi laboratorio">
                <about-this-portfolio style="padding: clamp(22px, 5vw, 40px)"></about-this-portfolio>
            </pm-modal>
        </div>
    </section>
`);

const getJson = (path) => fetch(path).then(r => {
    if (!r.ok) throw new Error(`${path}: ${r.status}`);
    return r.json();
});

class PortfolioElement extends HTMLElement {
    constructor() {
        super();
        this.attachShadow({ mode: 'open' }).adoptedStyleSheets = [baseSheet, own];
    }

    async connectedCallback() {
        this.shadowRoot.innerHTML = `<p class="status muted">Cargando…</p>`;
        try {
            const [contact, timeline, skills] = await Promise.all([
                getJson('/cv-data/contact.json?v=2026112930'),
                getJson('/cv-data/timeline.json?v=2026112930'),
                getJson('/cv-data/skills.json?v=2026112930'),
            ]);
            this.render(contact, timeline, skills);
        } catch (e) {
            console.error(e);
            this.shadowRoot.innerHTML = `<p class="status muted">No he podido cargar el portfolio. <a href="/cv">Mira el CV</a>.</p>`;
        }
    }

    render(contact, timeline, skills) {
        const frag = stamp(tpl);

        frag.querySelector('portfolio-hero').data = contact;

        const own = timeline.filter(t => t.tipo === 'propio').flatMap(t => t.projects);
        frag.querySelector('.projects').append(...own.map(p => {
            const card = document.createElement('project-card');
            card.project = p;
            return card;
        }));

        frag.querySelector('experience-list').items = timeline.filter(t => t.tipo !== 'propio');

        frag.querySelector('.stack').tags = skills.technologies || [];
        frag.querySelector('.facts').innerHTML = [
            ...(skills.education || []).map(e => `<p>🎓 <b>${esc(e.title)}</b> <span class="muted">${esc(e.period)}</span></p>`),
            `<p>🗣️ ${(skills.languages || []).map(l => `<b>${esc(l.name)}</b> ${esc(l.level)}`).join(' · ')}</p>`,
        ].join('');

        this.shadowRoot.replaceChildren(frag);
        this.observeReveal();
    }

    observeReveal() {
        const io = new IntersectionObserver(entries => entries.forEach(e => {
            if (e.isIntersecting) { e.target.classList.add('in'); io.unobserve(e.target); }
        }), { threshold: 0.08 });
        this.shadowRoot.querySelectorAll('.reveal').forEach(el => io.observe(el));
    }
}

customElements.define('pascualmg-portfolio', PortfolioElement);
export default PortfolioElement;
