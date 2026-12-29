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

class Post implements \JsonSerializable
{
    //properties from schema.org
    public Slug $slug;
    public ?string $authorType = null;
    public bool $autodestruido = false;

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

    /** Las líneas del .org que mandan en el comportamiento del post: se conservan al editarlo sin .org. */
    public function cabeceraQueSeConserva(): ?string
    {
        $lineas = array_filter([$this->autodestruccion()?->comoLinea(), $this->cadena()->comoLineas()]);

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
        ] + ($mecha === null ? [] : ['autodestruccion' => $mecha->cuando->format(\DateTimeInterface::ATOM)]);
    }
}
