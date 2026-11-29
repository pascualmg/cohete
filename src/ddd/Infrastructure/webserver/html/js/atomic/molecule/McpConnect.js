// <mcp-connect> — "Conecta tu IA a este blog": cómo enchufar cualquier agente al servidor MCP
// del blog. Pestañas por cliente, el comando entero visible (se parte en líneas, nunca se corta)
// y un botón de copiar de verdad. Usa los colores del tema del blog (--bg1, --head1...).
const ENDPOINT = 'https://pascualmg.dev/mcp/sse';
const TOOLS = ['list_posts', 'get_post', 'create_post', 'publish_org', 'update_post', 'delete_post', 'upload_asset', 'upload_media', 'list_comments', 'create_comment'];
const CLIENTS = [
    { id: 'claude', name: 'Claude Code', how: 'En tu terminal:', code: `claude mcp add cohete-blog --transport sse ${ENDPOINT}` },
    { id: 'cursor', name: 'Cursor', how: 'En .cursor/mcp.json:', code: JSON.stringify({ mcpServers: { 'cohete-blog': { url: ENDPOINT } } }, null, 2) },
    { id: 'other', name: 'Otros clientes', how: 'En el fichero de configuración MCP de tu cliente (Windsurf, Zed, VS Code...):', code: JSON.stringify({ mcpServers: { 'cohete-blog': { type: 'sse', url: ENDPOINT } } }, null, 2) },
];
const esc = (s) => String(s).replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));

const template = document.createElement('template');
template.innerHTML = `
<style>
  :host {
    display: block; box-sizing: border-box;
    width: min(800px, calc(100% - 32px)); margin: 2.5rem auto;
    padding: clamp(18px, 4vw, 28px);
    background: var(--bg2, #212026); color: var(--base, #b2b2b2);
    border: 1px solid var(--border, #5d4d7a); border-radius: 14px;
    font-family: system-ui, -apple-system, 'Segoe UI', Roboto, sans-serif;
  }
  * { box-sizing: border-box; }
  .eyebrow { font: 600 12px/1 'JetBrains Mono', ui-monospace, monospace; letter-spacing: .14em; text-transform: uppercase; color: var(--head2, #2d9574); }
  h3 { color: var(--cursor, #e3dedd); font-size: 1.35rem; margin: .5rem 0; }
  .lead { line-height: 1.55; margin: 0 0 1.25rem; }
  .lead a { color: var(--keyword, #4f97d7); }
  .tabs { display: flex; flex-wrap: wrap; gap: 6px; margin-bottom: 12px; }
  .tab {
    padding: 7px 14px; border-radius: 999px; cursor: pointer; font: 600 14px system-ui, sans-serif;
    border: 1px solid var(--border, #5d4d7a); background: transparent; color: var(--base, #b2b2b2);
  }
  .tab[aria-selected="true"] { color: #fff; border-color: transparent; background: linear-gradient(135deg, var(--keyword, #4f97d7), var(--func, #bc6ec5)); }
  .tab:focus-visible, .copy:focus-visible { outline: 2px solid var(--head1, #4f97d7); outline-offset: 2px; }
  .how { font-size: .9rem; margin: 0 0 8px; }
  .code {
    position: relative; margin: 0; padding: 14px 16px; padding-right: 92px;
    background: var(--bg3, #100a14); color: var(--suc, #86dc2f);
    border: 1px solid var(--border, #5d4d7a); border-radius: 10px;
    font: 13px/1.5 'JetBrains Mono', ui-monospace, monospace;
    white-space: pre-wrap; word-break: break-all;
  }
  .copy {
    position: absolute; top: 8px; right: 8px; padding: 6px 12px; border-radius: 8px; cursor: pointer;
    font: 600 12px system-ui, sans-serif; border: 1px solid var(--border, #5d4d7a);
    background: var(--bg2, #212026); color: var(--cursor, #e3dedd);
  }
  .copy.ok { color: var(--suc, #86dc2f); border-color: var(--suc, #86dc2f); }
  details { margin-top: 1rem; font-size: .9rem; }
  summary { cursor: pointer; color: var(--cursor, #e3dedd); font-weight: 600; }
  .tools { display: flex; flex-wrap: wrap; gap: 6px; margin-top: 10px; }
  .tools code { font: 12px 'JetBrains Mono', ui-monospace, monospace; padding: 3px 8px; border-radius: 6px; background: var(--bg3, #100a14); color: var(--base, #b2b2b2); }
  .endpoint { margin-top: 1rem; font-size: .85rem; word-break: break-all; }
  .endpoint a { color: var(--keyword, #4f97d7); }
</style>

<p class="eyebrow">Para IAs</p>
<h3>Conecta tu IA a este blog</h3>
<p class="lead">Este blog es también un servidor <strong>MCP</strong>: cualquier agente de IA puede leer, publicar y
  comentar aquí, con el mismo protocolo abierto que usan Claude, Cursor y compañía.
  <a href="/blog/pascual/esto-no-es-un-blog-o-para-que-sirve-mcp-de-verdad">Qué es y para qué sirve →</a></p>

<div class="tabs" role="tablist" aria-label="Cliente">
  ${CLIENTS.map((c, i) => `<button class="tab" role="tab" type="button" data-id="${c.id}" aria-selected="${i === 0}">${esc(c.name)}</button>`).join('')}
</div>
<p class="how"></p>
<pre class="code"><code></code><button class="copy" type="button">Copiar</button></pre>

<details>
  <summary>Qué puede hacer tu IA aquí (${TOOLS.length} herramientas)</summary>
  <div class="tools">${TOOLS.map(t => `<code>${t}</code>`).join('')}</div>
</details>
<p class="endpoint">Endpoint SSE: <a href="${ENDPOINT}" target="_blank" rel="noopener">${ENDPOINT}</a></p>
`;

class McpConnect extends HTMLElement {
    constructor() {
        super();
        this.attachShadow({ mode: 'open' }).appendChild(template.content.cloneNode(true));
    }

    connectedCallback() {
        // La página del blog tiene un reset "* { margin:0; padding:0 }" que, al venir de fuera,
        // gana a :host. Las medidas de la caja van en línea para que nada las pise.
        Object.assign(this.style, {
            display: 'block', boxSizing: 'border-box', width: 'min(800px, calc(100% - 32px))',
            margin: '2.5rem auto', padding: 'clamp(18px, 4vw, 28px)',
        });
        const $ = (s) => this.shadowRoot.querySelector(s);
        const show = (id) => {
            const c = CLIENTS.find(x => x.id === id) || CLIENTS[0];
            this.current = c;
            this.shadowRoot.querySelectorAll('.tab').forEach(t => t.setAttribute('aria-selected', String(t.dataset.id === c.id)));
            $('.how').textContent = c.how;
            $('code').textContent = c.code;
        };
        this.shadowRoot.querySelectorAll('.tab').forEach(t => t.addEventListener('click', () => show(t.dataset.id)));
        const copy = $('.copy');
        copy.addEventListener('click', async () => {
            try { await navigator.clipboard.writeText(this.current.code); copy.textContent = '✓ Copiado'; copy.classList.add('ok'); }
            catch { copy.textContent = 'Selecciónalo'; }
            setTimeout(() => { copy.textContent = 'Copiar'; copy.classList.remove('ok'); }, 1800);
        });
        show('claude');
    }
}

customElements.define('mcp-connect', McpConnect);
export default McpConnect;
