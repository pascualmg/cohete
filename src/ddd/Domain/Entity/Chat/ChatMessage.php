<?php

namespace pascualmg\cohete\ddd\Domain\Entity\Chat;

/**
 * Un mensaje del chat en tiempo real del blog.
 *
 * El chat es anónimo: `sender` es el UUID de la conexión WebSocket que lo envió (cambia en
 * cada visita). Lo que importa del mensaje es el texto y cuándo se dijo.
 */
final class ChatMessage implements \JsonSerializable
{
    public const MAX_LENGTH = 1000;

    private function __construct(
        public readonly string $id,
        public readonly string $sender,
        public readonly string $body,
        public readonly \DateTimeImmutable $createdAt,
    ) {
    }

    /** Devuelve null si el texto no vale (vacío o demasiado largo): el chat lo ignora sin más. */
    public static function write(string $id, string $sender, string $body): ?self
    {
        $body = trim($body);
        if ($body === '' || mb_strlen($body) > self::MAX_LENGTH) {
            return null;
        }
        return new self($id, $sender, $body, new \DateTimeImmutable());
    }

    public static function fromPrimitives(string $id, string $sender, string $body, string $createdAt): self
    {
        return new self($id, $sender, $body, new \DateTimeImmutable($createdAt));
    }

    /** Forma en la que viaja por el WebSocket (compatible con <chat-box>: msg + uuid). */
    public function jsonSerialize(): array
    {
        return [
            'msg' => $this->body,
            'uuid' => $this->sender,
            'at' => $this->createdAt->format(\DateTimeInterface::ATOM),
        ];
    }
}
