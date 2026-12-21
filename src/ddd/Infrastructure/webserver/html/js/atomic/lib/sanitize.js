/**
 * sanitize.js - lista blanca para el HTML de posts (articleBody).
 *
 * Los posts son HTML escrito por autores NO fiables (cualquiera puede reclamar un
 * autor sin token), asi que NUNCA se inyecta articleBody sin pasar por aqui.
 *
 * Usa DOMPurify vendorizado (js/third_party/dompurify, version fija, sin CDN).
 * La lista de etiquetas sale de lo que usan los posts reales (org->HTML de pandoc:
 * tablas, pre/code con clases de resaltado, audio/video/source, figure, details, checkboxes
 * de tareas, un svg inline, un iframe a un subdominio propio, el player de Twitch...).
 * Fuera siempre: script, style (etiqueta), form, object/embed, on*, javascript: en href/src.
 *
 * Espejo en PHP: src/ddd/Domain/Service/HtmlSanitizer.php (mantener ambas listas a la par).
 */
import DOMPurify from '../../third_party/dompurify/purify.es.js';

const TAGS = [
    'a', 'abbr', 'audio', 'b', 'blockquote', 'br', 'caption', 'cite', 'code', 'col', 'colgroup',
    'dd', 'del', 'details', 'dfn', 'div', 'dl', 'dt', 'em', 'figcaption', 'figure',
    'h1', 'h2', 'h3', 'h4', 'h5', 'h6', 'hr', 'i', 'iframe', 'img', 'input', 'ins', 'kbd', 'label',
    'li', 'mark', 'ol', 'p', 'pre', 'q', 's', 'samp', 'small', 'source', 'span',
    'strong', 'sub', 'summary', 'sup', 'table', 'tbody', 'td', 'tfoot', 'th', 'thead', 'time',
    'tr', 'track', 'u', 'ul', 'var', 'video',
    // svg inline (solo formas y texto; sin use/foreignObject/image/script/style)
    'svg', 'g', 'defs', 'marker', 'path', 'rect', 'circle', 'ellipse', 'line', 'polyline',
    'polygon', 'text', 'tspan',
];

const ATTRS = [
    'class', 'id', 'style', 'title', 'lang', 'dir', 'role', 'tabindex',
    'href', 'target', 'rel', 'src', 'alt', 'width', 'height', 'loading', 'type',
    'controls', 'preload', 'loop', 'muted', 'autoplay', 'playsinline', 'poster', 'start', 'reversed',
    'colspan', 'rowspan', 'scope', 'open', 'checked', 'disabled', 'datetime', 'cite', 'kind', 'srclang', 'label',
    'allowfullscreen', 'frameborder',
    // svg
    'viewBox', 'xmlns', 'd', 'x', 'y', 'x1', 'y1', 'x2', 'y2', 'cx', 'cy', 'r', 'rx', 'ry', 'points',
    'fill', 'stroke', 'stroke-width', 'stroke-dasharray', 'stroke-linecap', 'stroke-linejoin',
    'font-size', 'font-weight', 'font-family', 'text-anchor', 'dominant-baseline', 'transform', 'opacity',
    'marker-end', 'marker-start', 'markerWidth', 'markerHeight', 'refX', 'refY', 'orient', 'markerUnits',
    'preserveAspectRatio',
];

// ids que, en el documento principal, pisarian propiedades globales (DOM clobbering)
const CLOBBER = new Set([
    'location', 'document', 'window', 'top', 'self', 'parent', 'frames', 'opener', 'cookie', 'name', 'length',
    'history', 'navigator', 'localstorage', 'sessionstorage', 'fetch', 'eval', 'alert', 'constructor', '__proto__',
]);

// iframe: solo https a SUBDOMINIOS de pascualmg.dev (origen distinto del blog).
const IFRAME_HOST = /^[a-z0-9-]+(\.[a-z0-9-]+)*\.pascualmg\.dev$/i;

// iframe de Twitch: prefijo EXACTO, comparacion literal (sin normalizar ni minusculas). Espejo de HtmlSanitizer.php.
// El prefijo fija esquema, host y puerto. Solo estos atributos sobreviven en ese iframe.
const TWITCH_PLAYER_PREFIX = 'https://player.twitch.tv/?';
const TWITCH_IFRAME_ATTRS = ['src', 'width', 'height', 'allowfullscreen', 'frameborder', 'title', 'style'];

export function safeStyle(css) {
    return String(css).split(';').map((d) => d.trim()).filter((d) => {
        if (!d) return false;
        const low = d.toLowerCase().replace(/\\/g, '').replace(/\s+/g, ' ');
        if (/url\s*\(|expression|javascript:|vbscript:|behavior|binding|@import|image-set/.test(low)) return false;
        if (/^position\s*:\s*(fixed|sticky)/.test(low)) return false;
        return true;
    }).join('; ');
}

let ready = false;
function install() {
    if (ready) return;
    ready = true;
    DOMPurify.addHook('uponSanitizeAttribute', (node, data) => {
        const name = data.attrName;
        if (name === 'style') {
            data.attrValue = safeStyle(data.attrValue);
        } else if (name === 'id' && CLOBBER.has(String(data.attrValue).toLowerCase())) {
            data.keepAttr = false;
        } else if (name === 'type' && node.nodeName === 'INPUT' && String(data.attrValue).toLowerCase() !== 'checkbox') {
            data.keepAttr = false;
        } else if (name === 'src' && node.nodeName === 'IFRAME') {
            if (String(data.attrValue).startsWith(TWITCH_PLAYER_PREFIX)) return;
            try {
                const u = new URL(data.attrValue, 'https://pascualmg.dev/');
                if (u.protocol !== 'https:' || !IFRAME_HOST.test(u.hostname)) data.keepAttr = false;
            } catch {
                data.keepAttr = false;
            }
        }
    });
    DOMPurify.addHook('afterSanitizeAttributes', (node) => {
        if (node.nodeName === 'INPUT') {
            node.setAttribute('disabled', ''); // los checkboxes de tareas son solo de lectura
            if (node.getAttribute('type') !== 'checkbox') node.remove();
        }
        if (node.nodeName === 'IFRAME') {
            if (!node.hasAttribute('src')) { node.remove(); return; }
            while (node.firstChild) node.removeChild(node.firstChild); // sin iframes anidados
            if (node.getAttribute('src').startsWith(TWITCH_PLAYER_PREFIX)) {
                for (const attr of Array.from(node.attributes)) {
                    if (!TWITCH_IFRAME_ATTRS.includes(attr.name.toLowerCase())) node.removeAttribute(attr.name);
                }
            }
            node.setAttribute('sandbox', 'allow-scripts allow-same-origin allow-forms allow-popups');
            node.setAttribute('referrerpolicy', 'no-referrer');
        }
        if (node.nodeName === 'A' && node.hasAttribute('target')) {
            node.setAttribute('rel', 'noopener noreferrer');
        }
    });
}

/** @param {string} html articleBody sin fiar. @returns {string} HTML seguro. */
export function sanitizePostHtml(html) {
    install();
    return DOMPurify.sanitize(String(html ?? ''), {
        ALLOWED_TAGS: TAGS,
        ALLOWED_ATTR: ATTRS,
        ALLOW_DATA_ATTR: true,
        ALLOW_ARIA_ATTR: true,
        ALLOW_UNKNOWN_PROTOCOLS: false,
    });
}

export default sanitizePostHtml;
