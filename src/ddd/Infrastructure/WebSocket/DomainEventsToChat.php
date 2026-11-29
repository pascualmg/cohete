<?php

namespace pascualmg\cohete\ddd\Infrastructure\WebSocket;

use Cohete\Bus\MessageBus;
use pascualmg\cohete\ddd\Domain\Entity\Author\ValueObject\AuthorSlug;
use pascualmg\cohete\ddd\Domain\Entity\Chat\ChatMessage;
use pascualmg\cohete\ddd\Domain\Entity\Post\Post;
use pascualmg\cohete\ddd\Domain\Entity\Post\ValueObject\PostId;
use pascualmg\cohete\ddd\Domain\Entity\PostRepository;
use Psr\Log\LoggerInterface;
use Ramsey\Uuid\Uuid;

/**
 * El blog se cuenta solo: escucha eventos de dominio en el bus y los anuncia en el chat.
 *
 * Event-driven de verdad: ni el post ni el comentario saben que existe un chat. Publican su
 * evento y siguen; quien quiera enterarse, se suscribe. Mañana otro suscriptor puede mandar
 * un correo o un Telegram con el mismo evento, sin tocar el dominio.
 */
final class DomainEventsToChat
{
    private const BASE = 'https://pascualmg.dev/blog';

    public function __construct(
        private readonly Chat $chat,
        private readonly PostRepository $posts,
        private readonly LoggerInterface $logger,
    ) {
    }

    public function listenTo(MessageBus $bus): void
    {
        $bus->subscribe('domain_event.post_created', fn ($data) => $this->postCreated($data));
        $bus->subscribe('domain_event.comment_published', fn ($data) => $this->commentPublished($data));
    }

    private function postCreated(mixed $data): void
    {
        $post = is_array($data) ? ($data[0] ?? null) : $data;
        if (!$post instanceof Post) {
            return;
        }
        $p = $post->jsonSerialize();
        $this->chat->announce(ChatMessage::announce(
            Uuid::uuid4()->toString(),
            "📝 {$p['author']} acaba de publicar: {$p['headline']}",
            self::urlOf($p),
        ));
    }

    private function commentPublished(mixed $data): void
    {
        if (!is_array($data) || !isset($data['postId'], $data['authorName'])) {
            return;
        }
        $author = (string) $data['authorName'];
        $this->posts->findById(PostId::from((string) $data['postId']))->then(
            function ($post) use ($author): void {
                if (!$post instanceof Post) {
                    return;
                }
                $p = $post->jsonSerialize();
                $this->chat->announce(ChatMessage::announce(
                    Uuid::uuid4()->toString(),
                    "💬 {$author} ha comentado en: {$p['headline']}",
                    self::urlOf($p),
                ));
            },
            fn (\Throwable $e) => $this->logger->warning('chat: no se pudo anunciar un comentario', ['error' => $e->getMessage()])
        );
    }

    /** @param array<string, mixed> $p */
    private static function urlOf(array $p): string
    {
        return self::BASE . '/' . AuthorSlug::from((string) $p['author']) . '/' . $p['slug'];
    }
}
