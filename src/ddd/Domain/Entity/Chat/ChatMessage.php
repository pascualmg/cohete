<?php

namespace pascualmg\cohete\ddd\Domain\Entity\Chat;

/**
 * Un mensaje del chat en tiempo real del blog.
 *
 * `sender` es el UUID de la conexión WebSocket que lo envió (cambia en cada visita) y `name`
 * el nombre que el usuario se pone, libre y sin registro ("Anónimo" si no se pone ninguno).
 */
final class ChatMessage implements \JsonSerializable
{
    public const MAX_LENGTH = 1000;
    public const MAX_NAME = 30;
    public const ANONYMOUS = 'Anónimo';
    public const SYSTEM = 'system';

    private function __construct(
        public readonly string $id,
        public readonly string $sender,
        public readonly string $name,
        public readonly string $body,
        public readonly \DateTimeImmutable $createdAt,
        public readonly ?string $url = null,
    ) {
    }

    /** Devuelve null si el texto no vale (vacío o demasiado largo): el chat lo ignora sin más. */
    public static function write(string $id, string $sender, string $name, string $body): ?self
    {
        $body = trim($body);
        if ($body === '' || mb_strlen($body) > self::MAX_LENGTH) {
            return null;
        }
        return new self($id, $sender, self::cleanName($name), $body, new \DateTimeImmutable());
    }

    /** Aviso del propio sistema (un evento de dominio contado en el chat), con enlace opcional. */
    public static function announce(string $id, string $text, ?string $url = null): self
    {
        return new self($id, self::SYSTEM, 'Cohete', mb_substr($text, 0, self::MAX_LENGTH), new \DateTimeImmutable(), $url);
    }

    public static function fromPrimitives(string $id, string $sender, ?string $name, string $body, string $createdAt, ?string $url = null): self
    {
        return new self($id, $sender, self::cleanName($name ?? ''), $body, new \DateTimeImmutable($createdAt), $url);
    }

    public function isSystem(): bool
    {
        return $this->sender === self::SYSTEM;
    }

    /** Sin nombre (o con uno de puro espacio) eres Anónimo; los nombres largos se recortan. */
    public static function cleanName(string $name): string
    {
        $name = trim(preg_replace('/\s+/u', ' ', $name) ?? '');
        return $name === '' ? self::ANONYMOUS : mb_substr($name, 0, self::MAX_NAME);
    }

    /** Forma en la que viaja por el WebSocket (compatible con <chat-box>: msg + uuid). */
    public function jsonSerialize(): array
    {
        return [
            'msg' => $this->body,
            'uuid' => $this->sender,
            'name' => $this->name,
            'at' => $this->createdAt->format(\DateTimeInterface::ATOM),
        ] + ($this->isSystem() ? ['system' => true] : []) + ($this->url !== null ? ['url' => $this->url] : []);
    }
}
