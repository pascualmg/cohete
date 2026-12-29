<?php

declare(strict_types=1);

namespace pascualmg\cohete\ddd\Domain\Entity\Post\ValueObject;

/**
 * «Este mensaje se autodestruirá en…». Se escribe en el .org:
 *
 *   #+AUTODESTRUCCION: 30m | 24h | 7d        (desde que se publica)
 *   #+AUTODESTRUCCION: 2026-12-31 23:59      (hora de Madrid)
 */
final readonly class Autodestruccion
{
    private const LINEA = '/^#\+AUTODESTRUCCI[OÓ]N:[ \t]*(.*?)[ \t]*$/iu';
    private const UNIDADES = ['m' => 60, 'h' => 3600, 'd' => 86400];
    private const MAX_SEGUNDOS = 10 * 366 * 86400;

    private function __construct(public \DateTimeImmutable $cuando)
    {
    }

    /**
     * @throws \InvalidArgumentException si la línea está pero no se entiende: mejor no publicar que creer que se borrará
     */
    public static function deOrg(?string $org, \DateTimeImmutable $publicado): ?self
    {
        $valor = self::enLaCabecera($org ?? '');
        if ($valor === null) {
            return null;
        }

        if (preg_match('/^(\d{1,7}) ?([mhd])$/i', $valor, $m) === 1) {
            $segundos = (int) $m[1] * self::UNIDADES[strtolower($m[2])];
            if ($segundos > 0 && $segundos <= self::MAX_SEGUNDOS) {
                return new self($publicado->setTimestamp($publicado->getTimestamp() + $segundos));
            }
        }

        $fecha = \DateTimeImmutable::createFromFormat('!Y-m-d H:i', $valor, new \DateTimeZone('Europe/Madrid'));
        if ($fecha !== false && $fecha->format('Y-m-d H:i') === $valor) {
            return new self($fecha);
        }

        throw new \InvalidArgumentException(
            "#+AUTODESTRUCCION no se entiende: «{$valor}». Vale 30m, 24h, 7d o 2026-12-31 23:59"
        );
    }

    /** Solo la cabecera (las primeras lineas #+ o vacias): un post puede ensenar la linea en un ejemplo. */
    private static function enLaCabecera(string $org): ?string
    {
        foreach (preg_split('/\R/', $org) ?: [] as $linea) {
            if (preg_match(self::LINEA, $linea, $m) === 1) {
                return $m[1];
            }
            if (trim($linea) !== '' && !str_starts_with($linea, '#+')) {
                return null;
            }
        }

        return null;
    }

    public function haPasado(\DateTimeImmutable $ahora): bool
    {
        return $ahora >= $this->cuando;
    }

    /** La misma hora límite, ya fija: para no perderla al editar desde la web, que no manda el .org. */
    public function comoLinea(): string
    {
        return '#+AUTODESTRUCCION: '
            . $this->cuando->setTimezone(new \DateTimeZone('Europe/Madrid'))->format('Y-m-d H:i');
    }
}
