<?php

namespace pascualmg\cohete\ddd\Domain\Entity\Post;

use pascualmg\cohete\ddd\Domain\Entity\Post\ValueObject\ArticleBody;
use pascualmg\cohete\ddd\Domain\Entity\Post\ValueObject\Author;
use pascualmg\cohete\ddd\Domain\Entity\Post\ValueObject\Autodestruccion;
use pascualmg\cohete\ddd\Domain\Entity\Post\ValueObject\Cadena;
use pascualmg\cohete\ddd\Domain\Entity\Post\ValueObject\DatePublished;
use pascualmg\cohete\ddd\Domain\Entity\Post\ValueObject\HeadLine;
use pascualmg\cohete\ddd\Domain\Entity\Post\ValueObject\PostId;
use pascualmg\cohete\ddd\Domain\Entity\Post\ValueObject\Slug;
use pascualmg\cohete\ddd\Domain\Entity\Post\ValueObject\Vistas;

class Post implements \JsonSerializable
{
    //properties from schema.org
    public Slug $slug;
    public ?string $authorType = null;
    public bool $autodestruido = false;
    /** Con las vistas contadas y sin abrir: no lleva ni el texto ni el .org, solo su cabecera. */
    public bool $sellado = false;
    public int $vistasGastadas = 0;
    private ?string $cabeceraGuardada = null;

    public const AVISO_SELLADO = '<p>🔒 Este post tiene las vistas contadas: hay que abrirlo para leerlo.</p>';

    public function __construct(
        public PostId $id,
        public readonly HeadLine $headline,
        public readonly ArticleBody $articleBody,
        public readonly Author $author,
        public readonly DatePublished $datePublished,
        public readonly ?string $orgSource = null,
        ?string $slug = null,
    ) {
        // Si el cliente pasa un slug explicito (ej. via #+SLUG del frontmatter
        // org), lo respetamos. En otro caso lo derivamos del headline como
        // siempre. Slug::from() normaliza en ambos casos.
        $this->slug = Slug::from($slug ?? (string)$this->headline);
    }

    public static function fromPrimitives(
        string $id,
        string $headline,
        string $articleBody,
        string $author,
        string $datePublished,
        ?string $orgSource = null,
        ?string $slug = null,
        ?string $authorType = null,
        int $vistasGastadas = 0,
    ): Post {
        $post = new Post(
            PostId::from($id),
            HeadLine::from($headline),
            ArticleBody::from($articleBody),
            Author::from($author),
            DatePublished::from($datePublished),
            $orgSource,
            $slug,
        );
        $post->authorType = $authorType;
        $post->vistasGastadas = $vistasGastadas;
        return $post;
    }

    public function autodestruccion(): ?Autodestruccion
    {
        try {
            return Autodestruccion::deOrg($this->orgSource, new \DateTimeImmutable((string)$this->datePublished));
        } catch (\InvalidArgumentException) {
            return null; // al publicar ya se rechaza; un .org antiguo con la linea rara se queda como estaba
        }
    }

    public function cadena(): Cadena
    {
        return Cadena::deOrg($this->orgSource);
    }

    /** Cuántas veces se puede ver; null si no tiene límite. Una línea que no se entienda cierra: una vista. */
    public function vistas(): ?int
    {
        try {
            return Vistas::deOrg($this->orgSource);
        } catch (\InvalidArgumentException) {
            return 1;
        }
    }

    public function agotado(): bool
    {
        $limite = $this->vistas();

        return $limite !== null && $this->vistasGastadas >= $limite;
    }

    /** Lo que ve todo el mundo de un post con las vistas contadas: el título y un aviso. */
    public function sellar(): self
    {
        preg_match_all(
            '/^#\+(?:AUTODESTRUCCI[OÓ]N|VISTAS|PALABRAS|PALABRA|SIGUE):.*$/imu',
            preg_split('/^(?!#\+|[ \t]*\r?$)/m', $this->orgSource ?? '', 2)[0],
            $lineas
        );
        $sellado = new self(
            $this->id,
            $this->headline,
            ArticleBody::from(self::AVISO_SELLADO),
            $this->author,
            $this->datePublished,
            implode("\n", array_map('rtrim', $lineas[0])),
            (string)$this->slug,
        );
        $sellado->authorType = $this->authorType;
        $sellado->vistasGastadas = $this->vistasGastadas;
        $sellado->sellado = true;

        return $sellado;
    }

    /** Las líneas del .org que mandan en el comportamiento del post: se conservan al editarlo sin .org. */
    public function cabeceraQueSeConserva(): ?string
    {
        if ($this->cabeceraGuardada !== null) {
            return $this->cabeceraGuardada;
        }
        $vistas = $this->vistas();
        $lineas = array_filter([
            $this->autodestruccion()?->comoLinea(),
            $vistas === null ? null : "#+VISTAS: {$vistas}",
            $this->cadena()->comoLineas(),
        ]);

        return $lineas === [] ? null : implode("\n", $lineas);
    }

    /** Lo que queda pasada su hora: el sitio y el autor (para poder republicar), sin titulo, texto ni .org. */
    public function cenizas(): self
    {
        $cenizas = new self(
            $this->id,
            HeadLine::from("Este mensaje se ha autodestruido"),
            ArticleBody::from("<p>Este mensaje se ha autodestruido.</p>"),
            $this->author,
            $this->datePublished,
            null,
            (string)$this->slug,
        );
        $cenizas->authorType = $this->authorType;
        $cenizas->autodestruido = true;
        // Editar unas cenizas no las destapa: la cabecera se guarda aunque no se ensene.
        $cenizas->cabeceraGuardada = $this->cabeceraQueSeConserva();

        return $cenizas;
    }

    public function jsonSerialize(): array
    {
        $mecha = $this->autodestruccion();

        return [
            'id' => (string)$this->id,
            'headline' => (string)$this->headline,
            'slug' => (string)$this->slug,
            'articleBody' => (string)$this->articleBody,
            'author' => (string)$this->author,
            'datePublished' => (string)$this->datePublished,
            'orgSource' => $this->orgSource,
        ] + ($mecha === null ? [] : ['autodestruccion' => $mecha->cuando->format(\DateTimeInterface::ATOM)])
            + ($this->sellado ? ['vistasQuedan' => max(0, $this->vistas() - $this->vistasGastadas)] : []);
    }
}
