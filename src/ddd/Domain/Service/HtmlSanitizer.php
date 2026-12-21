<?php

namespace pascualmg\cohete\ddd\Domain\Service;

/**
 * Lista blanca para el HTML de los posts (articleBody). Autores NO fiables pueden publicar
 * HTML, asi que todo lo que se vaya a pintar o a guardar pasa por aqui.
 *
 * Espejo en JS: html/js/atomic/lib/sanitize.js (DOMPurify). Mantener las listas a la par.
 * La lista sale de lo que usan los posts reales (pandoc: tablas, pre/code con clases,
 * audio/video/source, figure, checkboxes de tareas, un svg inline, un iframe a un subdominio propio, el player de Twitch).
 *
 * Fuera siempre: script, style, object/embed, form, on*, javascript:/data: peligrosos en href/src,
 * comentarios, y estilos con url()/expression()/position:fixed.
 */
final class HtmlSanitizer
{
    private const TAGS = [
        'a', 'abbr', 'audio', 'b', 'blockquote', 'br', 'caption', 'cite', 'code', 'col', 'colgroup',
        'dd', 'del', 'details', 'dfn', 'div', 'dl', 'dt', 'em', 'figcaption', 'figure',
        'h1', 'h2', 'h3', 'h4', 'h5', 'h6', 'hr', 'i', 'iframe', 'img', 'input', 'ins', 'kbd', 'label',
        'li', 'mark', 'ol', 'p', 'pre', 'q', 's', 'samp', 'small', 'source', 'span',
        'strong', 'sub', 'summary', 'sup', 'table', 'tbody', 'td', 'tfoot', 'th', 'thead', 'time',
        'tr', 'track', 'u', 'ul', 'var', 'video',
        'svg', 'g', 'defs', 'marker', 'path', 'rect', 'circle', 'ellipse', 'line', 'polyline',
        'polygon', 'text', 'tspan',
    ];

    /** Se eliminan con todo su contenido (el resto de etiquetas no permitidas se "desenvuelven"). */
    private const DROP_WITH_CONTENT = [
        'script', 'style', 'object', 'embed', 'applet', 'template', 'noscript', 'textarea', 'select',
        'title', 'head', 'xmp', 'plaintext', 'noembed', 'noframes', 'base', 'link', 'meta', 'math',
        'foreignobject', 'frame', 'frameset', 'canvas',
    ];

    /** Atributos en minusculas (libxml baja el caso; el navegador arregla viewBox & co. de svg). */
    private const ATTRS = [
        'class', 'id', 'style', 'title', 'lang', 'dir', 'role', 'tabindex',
        'href', 'target', 'rel', 'src', 'alt', 'width', 'height', 'loading', 'type',
        'controls', 'preload', 'loop', 'muted', 'autoplay', 'playsinline', 'poster', 'start', 'reversed',
        'colspan', 'rowspan', 'scope', 'open', 'checked', 'disabled', 'datetime', 'cite', 'kind', 'srclang', 'label',
        'allowfullscreen', 'frameborder',
        'viewbox', 'xmlns', 'd', 'x', 'y', 'x1', 'y1', 'x2', 'y2', 'cx', 'cy', 'r', 'rx', 'ry', 'points',
        'fill', 'stroke', 'stroke-width', 'stroke-dasharray', 'stroke-linecap', 'stroke-linejoin',
        'font-size', 'font-weight', 'font-family', 'text-anchor', 'dominant-baseline', 'transform', 'opacity',
        'marker-end', 'marker-start', 'markerwidth', 'markerheight', 'refx', 'refy', 'orient', 'markerunits',
        'preserveaspectratio',
    ];

    /** Prefijo EXACTO (sensible a mayusculas, sin normalizar) del unico iframe externo permitido: el player de Twitch. */
    private const TWITCH_PLAYER_PREFIX = 'https://player.twitch.tv/?';

    /** Unicos atributos que conserva un iframe de Twitch (sandbox/referrerpolicy los pone el saneador). */
    private const TWITCH_IFRAME_ATTRS = ['src', 'width', 'height', 'allowfullscreen', 'frameborder', 'title', 'style'];

    private const URL_ATTRS = ['href', 'src', 'poster', 'cite'];

    /** ids que pisarian propiedades globales del documento (DOM clobbering). */
    private const CLOBBER_IDS = [
        'location', 'document', 'window', 'top', 'self', 'parent', 'frames', 'opener', 'cookie', 'name', 'length',
        'history', 'navigator', 'localstorage', 'sessionstorage', 'fetch', 'eval', 'alert', 'constructor', '__proto__',
    ];

    public static function sanitize(string $html): string
    {
        if (trim($html) === '') {
            return '';
        }

        $previous = libxml_use_internal_errors(true);
        $doc = new \DOMDocument();
        $loaded = $doc->loadHTML(
            '<?xml encoding="UTF-8"><div id="__root">' . $html . '</div>',
            LIBXML_HTML_NODEFDTD | LIBXML_NOERROR | LIBXML_NOWARNING | LIBXML_NONET
        );
        libxml_clear_errors();
        libxml_use_internal_errors($previous);

        $root = $loaded ? $doc->getElementById('__root') : null;
        if ($root === null) {
            // Si no se puede parsear, texto plano escapado: nunca se devuelve la entrada tal cual.
            return htmlspecialchars($html, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        }

        self::clean($root);

        $out = '';
        foreach ($root->childNodes as $child) {
            $out .= $doc->saveHTML($child);
        }

        return $out;
    }

    private static function clean(\DOMNode $parent): void
    {
        foreach (iterator_to_array($parent->childNodes) as $child) {
            if ($child instanceof \DOMText) {
                continue; // incluye CDATA: el serializador lo escapa
            }
            if (!$child instanceof \DOMElement) {
                $parent->removeChild($child); // comentarios, instrucciones de proceso...
                continue;
            }

            $tag = strtolower($child->localName ?? $child->nodeName);
            if (in_array($tag, self::DROP_WITH_CONTENT, true)) {
                $parent->removeChild($child);
                continue;
            }

            self::clean($child);

            if (!in_array($tag, self::TAGS, true)) {
                // Etiqueta desconocida: se conserva el texto/hijos ya limpios, se pierde la etiqueta.
                while ($child->firstChild !== null) {
                    $parent->insertBefore($child->firstChild, $child);
                }
                $parent->removeChild($child);
                continue;
            }

            if (!self::cleanAttributes($child, $tag)) {
                $parent->removeChild($child);
            }
        }
    }

    /** @return bool false si el elemento entero debe eliminarse */
    private static function cleanAttributes(\DOMElement $el, string $tag): bool
    {
        foreach (iterator_to_array($el->attributes) as $attr) {
            $name = strtolower($attr->nodeName);
            $value = $attr->value;
            $keep = false;

            if (str_starts_with($name, 'data-') || str_starts_with($name, 'aria-')) {
                $keep = preg_match('/^[a-z][a-z0-9_.-]*$/', $name) === 1;
            } elseif (in_array($name, self::ATTRS, true)) {
                $keep = true;
                if (in_array($name, self::URL_ATTRS, true)) {
                    $keep = self::isSafeUrl($value, $name === 'href' || $name === 'cite', $tag === 'img' || $tag === 'video' || $tag === 'audio' || $tag === 'source');
                } elseif ($name === 'id') {
                    $keep = !in_array(strtolower($value), self::CLOBBER_IDS, true);
                } elseif ($name === 'type' && $tag === 'input') {
                    $keep = strtolower($value) === 'checkbox';
                } elseif ($name === 'style') {
                    $safe = self::safeStyle($value);
                    if ($safe === '') {
                        $keep = false;
                    } elseif ($safe !== $value) {
                        $el->setAttribute('style', $safe);
                    }
                }
            }

            if (!$keep) {
                $el->removeAttribute($attr->nodeName);
            }
        }

        switch ($tag) {
            case 'a':
                if ($el->hasAttribute('target')) {
                    $el->setAttribute('rel', 'noopener noreferrer');
                }
                break;
            case 'input':
                if (strtolower($el->getAttribute('type')) !== 'checkbox') {
                    return false;
                }
                $el->setAttribute('disabled', '');
                break;
            case 'iframe':
                $src = $el->getAttribute('src');
                $isTwitch = self::isTwitchPlayer($src);
                if (!$isTwitch && !self::isOwnSubdomain($src)) {
                    return false;
                }
                // Un iframe no tiene hijos utiles (el navegador los trata como texto): fuera, para que no haya iframes anidados.
                while ($el->firstChild !== null) {
                    $el->removeChild($el->firstChild);
                }
                if ($isTwitch) {
                    foreach (iterator_to_array($el->attributes) as $attr) {
                        if (!in_array(strtolower($attr->nodeName), self::TWITCH_IFRAME_ATTRS, true)) {
                            $el->removeAttribute($attr->nodeName);
                        }
                    }
                }
                $el->setAttribute('sandbox', 'allow-scripts allow-same-origin allow-forms allow-popups');
                $el->setAttribute('referrerpolicy', 'no-referrer');
                break;
        }

        return true;
    }

    private static function isSafeUrl(string $url, bool $allowMailto, bool $allowDataMedia): bool
    {
        $u = preg_replace('/[\x00-\x20\x7f]+/', '', $url) ?? '';
        if ($u === '') {
            return true;
        }
        if (preg_match('/^([a-z][a-z0-9+.\-]*):/i', $u, $m) !== 1) {
            return true; // relativa, #ancla, //host
        }
        $scheme = strtolower($m[1]);
        if ($scheme === 'http' || $scheme === 'https') {
            return true;
        }
        if ($allowMailto && ($scheme === 'mailto' || $scheme === 'tel')) {
            return true;
        }
        if ($allowDataMedia && $scheme === 'data') {
            return preg_match('#^data:(image/(png|jpe?g|gif|webp|avif)|audio/[a-z0-9.+-]+|video/[a-z0-9.+-]+);base64,[a-z0-9+/=]*$#i', $u) === 1;
        }

        return false;
    }

    /** Comparacion literal del prefijo: sin trim, sin minusculas, sin parse_url. Host y puerto quedan fijados por el prefijo. */
    private static function isTwitchPlayer(string $url): bool
    {
        return str_starts_with($url, self::TWITCH_PLAYER_PREFIX);
    }

    private static function isOwnSubdomain(string $url): bool
    {
        $u = preg_replace('/[\x00-\x20\x7f]+/', '', $url) ?? '';
        $parts = parse_url($u);
        if ($parts === false || strtolower($parts['scheme'] ?? '') !== 'https' || !isset($parts['host'])) {
            return false;
        }

        return preg_match('/^[a-z0-9-]+(\.[a-z0-9-]+)*\.pascualmg\.dev$/i', $parts['host']) === 1;
    }

    private static function safeStyle(string $css): string
    {
        $kept = [];
        foreach (explode(';', $css) as $decl) {
            $decl = trim($decl);
            if ($decl === '') {
                continue;
            }
            $low = preg_replace('/\s+/', ' ', strtolower(str_replace('\\', '', $decl))) ?? '';
            if (preg_match('/url\s*\(|expression|javascript:|vbscript:|behavior|binding|@import|image-set/', $low) === 1) {
                continue;
            }
            if (preg_match('/^position\s*:\s*(fixed|sticky)/', $low) === 1) {
                continue;
            }
            $kept[] = $decl;
        }

        return implode('; ', $kept);
    }
}
