import ThemeSwitcher from "./themeSwitcher.js";

class ThemeToggler extends HTMLElement {
    constructor() {
        super();
        this.attachShadow({ mode: 'open' });
        this.currentThemeIndex = 0;
        this.defaultTheme = 'spacemacs-dark';

    }

    connectedCallback() {
        this.render();
        this.themeSwitcher = this.shadowRoot.querySelector('theme-switcher');
        this.themes = this.themeSwitcher.themeNames;

        if (!this.themeSwitcher) {
            console.error("No se puede localizar el theme switcher");
        }

        const saved = localStorage.getItem('cohete_theme');
        const initial = saved && this.themes.includes(saved) ? saved : this.defaultTheme;
        this.currentThemeIndex = Math.max(0, this.themes.indexOf(initial));
        this.updateTheme(initial);

        this.shadowRoot.querySelector('button').addEventListener('click', () => this.nextTheme());
    }

    render() {
        this.shadowRoot.innerHTML = `
        <style>
            /* Siempre a mano: fijo arriba a la derecha, en movil y en escritorio (como la X de cerrar). */
            :host {
                position: fixed;
                top: 12px;
                right: 12px;
                z-index: 950;
            }
            button {
                width: 46px;
                height: 46px;
                border-radius: 50%;
                border: 1px solid var(--border, #5d4d7a);
                background: var(--bg2, #212026);
                color: var(--base, #b2b2b2);
                font-size: 22px;
                line-height: 1;
                cursor: pointer;
                display: grid;
                place-items: center;
                box-shadow: 0 4px 14px rgba(0, 0, 0, 0.35);
                transition: transform 0.2s ease;
            }
            button:hover { transform: scale(1.08); }
            button:focus-visible { outline: 2px solid var(--head1, #4f97d7); outline-offset: 2px; }
        </style>
        <theme-switcher></theme-switcher>
        <button aria-label="Toggle theme"></button>
    `;
    }

    nextTheme() {
        this.currentThemeIndex = (this.currentThemeIndex + 1) % this.themes.length;
        this.updateTheme();
    }


    updateTheme(theme) {
        theme = theme || this.themes[this.currentThemeIndex];
        if (this.themeSwitcher) {
            this.themeSwitcher.setAttribute('theme', theme);
            const btn = this.shadowRoot.querySelector('button');
            btn.textContent = '🎨';
            btn.title = `Tema: ${theme} (pulsa para cambiar)`;
            btn.setAttribute('aria-label', `Cambiar tema (ahora: ${theme})`);
            localStorage.setItem('cohete_theme', theme);
        }
    }
}

customElements.define('theme-toggler', ThemeToggler);
export default ThemeToggler;