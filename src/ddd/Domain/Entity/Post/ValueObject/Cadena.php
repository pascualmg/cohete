<?php

declare(strict_types=1);

namespace pascualmg\cohete\ddd\Domain\Entity\Post\ValueObject;

use pascualmg\cohete\ddd\Domain\Service\Slugifier;

/**
 * Posts encadenados: un post deja palabras y otro coge una y sigue. Se escribe en la cabecera del .org:
 *
 *   #+PALABRAS: aura, six seven        las que deja para que otros sigan
 *   #+SIGUE: autor/slug                el post que continúa (vale pegar su enlace entero)
 *   #+PALABRA: aura                    la palabra que coge de él
 */
final readonly class Cadena
{
    private const MAX_PALABRAS = 8;
    private const MAX_LARGO = 30;

    /** @param list<string> $palabras */
    private function __construct(
        public array $palabras,
        public ?string $sigueAutor,
        public ?string $sigueSlug,
        public ?string $palabra,
    ) {
    }

    /** Lectura tolerante: lo que no se entienda se ignora. */
    public static function deOrg(?string $org): self
    {
        $cabecera = self::cabecera($org ?? '');

        $palabras = [];
        foreach (explode(',', $cabecera['PALABRAS'] ?? '') as $cruda) {
            $limpia = self::limpia($cruda);
            if ($limpia !== '') {
                $palabras[self::clave($limpia)] ??= $limpia;
            }
        }

        [$autor, $slug] = self::destino($cabecera['SIGUE'] ?? '');
        $palabra = self::limpia($cabecera['PALABRA'] ?? '');
        if ($slug === null || $palabra === '') {
            $autor = $slug = $palabra = null;
        }

        return new self(array_slice(array_values($palabras), 0, self::MAX_PALABRAS), $autor, $slug, $palabra);
    }

    /**
     * @throws \InvalidArgumentException si quiere encadenarse y no se entiende: mejor no publicar que quedar suelto
     */
    public static function validar(string $org): void
    {
        $cabecera = self::cabecera($org);
        if (!isset($cabecera['SIGUE']) && !isset($cabecera['PALABRA'])) {
            return;
        }
        if (self::deOrg($org)->sigueSlug === null) {
            throw new \InvalidArgumentException(
                'Para encadenar hacen falta las dos líneas: #+SIGUE: autor/slug y #+PALABRA: una-palabra'
            );
        }
    }

    /** Para comparar palabras sin que importen mayúsculas ni espacios de más. */
    public static function clave(string $palabra): string
    {
        return mb_strtolower(self::limpia($palabra));
    }

    /** Las líneas de cabecera, para no perderlas al editar desde la web, que no manda el .org. */
    public function comoLineas(): string
    {
        $lineas = [];
        if ($this->sigueSlug !== null) {
            $lineas[] = "#+SIGUE: {$this->sigueAutor}/{$this->sigueSlug}";
            $lineas[] = "#+PALABRA: {$this->palabra}";
        }
        if ($this->palabras !== []) {
            $lineas[] = '#+PALABRAS: ' . implode(', ', $this->palabras);
        }

        return implode("\n", $lineas);
    }

    private static function limpia(string $palabra): string
    {
        $limpia = trim(preg_replace('/[\s\p{C}]+/u', ' ', $palabra) ?? '');

        return trim(mb_substr($limpia, 0, self::MAX_LARGO));
    }

    /** @return array{0: ?string, 1: ?string} */
    private static function destino(string $valor): array
    {
        if (preg_match('~^(?:\S*/blog/)?([^/\s]+)/([^/\s?#]+)/?$~u', trim($valor), $m) !== 1) {
            return [null, null];
        }

        return [Slugifier::slugify($m[1]), Slugifier::slugify($m[2])];
    }

    /**
     * Solo las primeras lineas #+ o vacias: un post puede ensenar estas lineas en un ejemplo.
     *
     * @return array<string, string>
     */
    private static function cabecera(string $org): array
    {
        $valores = [];
        foreach (preg_split('/\R/', $org) ?: [] as $linea) {
            if (preg_match('/^#\+(PALABRAS|PALABRA|SIGUE):[ \t]*(.*?)[ \t]*$/i', $linea, $m) === 1) {
                $valores[strtoupper($m[1])] ??= $m[2];
            } elseif (trim($linea) !== '' && !str_starts_with($linea, '#+')) {
                break;
            }
        }

        return $valores;
    }
}
