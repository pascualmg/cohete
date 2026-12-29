<?php

declare(strict_types=1);

namespace pascualmg\cohete\ddd\Domain\Entity\Post\ValueObject;

/**
 * Posts que se ven un número contado de veces. Se escribe en la cabecera del .org:
 *
 *   #+VISTAS: 1        (de 1 a 10)
 */
final class Vistas
{
    private const MAXIMO = 10;

    /**
     * @throws \InvalidArgumentException si la línea está pero no se entiende: mejor no publicar que creer que se cierra
     */
    public static function deOrg(?string $org): ?int
    {
        foreach (preg_split('/\R/', $org ?? '') ?: [] as $linea) {
            if (preg_match('/^#\+VISTAS:[ \t]*(.*?)[ \t]*$/i', $linea, $m) === 1) {
                if (preg_match('/^\d{1,2}$/', $m[1]) === 1 && (int) $m[1] >= 1 && (int) $m[1] <= self::MAXIMO) {
                    return (int) $m[1];
                }
                throw new \InvalidArgumentException(
                    "#+VISTAS no se entiende: «{$m[1]}». Vale un número de 1 a " . self::MAXIMO
                );
            }
            if (trim($linea) !== '' && !str_starts_with($linea, '#+')) {
                break;
            }
        }

        return null;
    }
}
