import './pascualmg-portfolio.js?v=2026112917';
import './ThemeToogler.js?v=2026112917';
import '../molecule/SocialLinks.js';

// <spa-pascualmg> — el marco de la web: una barra fina arriba con lo importante a un toque
// (el blog, el CV, el laboratorio), el portfolio en medio y las redes abajo.
// Sin hamburguesa ni barra lateral: con cuatro enlaces no hacen falta y esconden el blog.
// El botón de tema (<theme-toggler>) va fijo arriba a la derecha; la barra le deja hueco.
const NAV = [
    { href: '/blog', text: 'Blog', primary: true },
    { href: '/cv', text: 'CV' },
    { href: 'https://pascualmg.github.io/web-components/lab/', text: 'Lab' },
    { href: '#reclutadores', text: '¿Recruiter?' },
];

class PascualmgSpa extends HTMLElement {
    constructor() {
        super();
        this.attachShadow({ mode: 'open' });
        this.shadowRoot.innerHTML = `
            <style>
                * { margin: 0; padding: 0; box-sizing: border-box; }
                :host {
                    display: grid;
                    grid-template-rows: auto 1fr auto;
                    min-height: 100vh;
                    font-family: system-ui, -apple-system, 'Segoe UI', Roboto, sans-serif;
                    background-color: var(--bg1);
                    color: var(--base);
                }
                .topbar {
                    position: sticky; top: 0; z-index: 900;
                    display: flex; align-items: center; gap: 14px;
                    padding: 10px 70px 10px 16px;           /* hueco a la derecha para el botón de tema */
                    min-height: 64px;
                    background: color-mix(in srgb, var(--bg2, #212026) 88%, transparent);
                    backdrop-filter: blur(8px);
                    border-bottom: 1px solid color-mix(in srgb, var(--border, #5d4d7a) 60%, transparent);
                }
                .brand {
                    font: 700 16px/1 'JetBrains Mono', ui-monospace, monospace;
                    color: var(--cursor, #e3dedd); text-decoration: none; white-space: nowrap;
                }
                .brand span { color: var(--head1, #4f97d7); }
                nav { display: flex; gap: 6px; margin-left: auto; overflow-x: auto; scrollbar-width: none; }
                nav::-webkit-scrollbar { display: none; }
                nav a {
                    padding: 8px 14px; border-radius: 999px; white-space: nowrap;
                    font-weight: 600; font-size: 14px; text-decoration: none;
                    color: var(--base, #b2b2b2); border: 1px solid transparent;
                }
                nav a:hover { color: var(--cursor, #e3dedd); border-color: var(--border, #5d4d7a); }
                nav a.primary {
                    color: #fff;
                    background: linear-gradient(135deg, var(--keyword, #4f97d7), var(--func, #bc6ec5));
                }
                nav a:focus-visible, .brand:focus-visible { outline: 2px solid var(--head1, #4f97d7); outline-offset: 2px; }
                .main-content { padding: 20px; }
                .footer { padding: 15px; text-align: center; background-color: var(--bg2); }
                @media (max-width: 520px) {
                    .topbar { gap: 8px; padding-left: 12px; }
                    .brand { font-size: 14px; }
                    nav a { padding: 7px 10px; font-size: 13px; }
                    nav a.secondary-mobile { display: none; }
                }
            </style>

            <header class="topbar">
                <a class="brand" href="/" aria-label="Inicio: portfolio de Pascual">pascualmg<span>.dev</span></a>
                <nav aria-label="Principal">
                    ${NAV.map(l => `<a href="${l.href}"${l.primary ? ' class="primary"' : (l.text === '¿Recruiter?' ? ' class="secondary-mobile"' : '')}>${l.text}</a>`).join('')}
                </nav>
                <theme-toggler></theme-toggler>
            </header>

            <main class="main-content">
                <pascualmg-portfolio></pascualmg-portfolio>
            </main>

            <footer class="footer">
                <social-links links='[
                           {"name": "phone", "url": "tel:+34693000983"},
                           {"name": "email", "url": "mailto:info@pascualmg.dev"},
                           {"name": "linkedin", "url": "https://www.linkedin.com/in/pascual-mu%C3%B1oz-gali%C3%A1n-7b4b3896/"},
                           {"name": "github", "url": "https://github.com/pascualmg"},
                           {"name": "twitter", "url": "https://twitter.com/pascualmg"}
                           ]'>
                </social-links>
            </footer>
        `;
    }
}

customElements.define('spa-pascualmg', PascualmgSpa);
