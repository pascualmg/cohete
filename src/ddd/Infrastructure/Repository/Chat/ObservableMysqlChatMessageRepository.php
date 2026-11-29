<?php

namespace pascualmg\cohete\ddd\Infrastructure\Repository\Chat;

use pascualmg\cohete\ddd\Domain\Entity\Chat\ChatMessage;
use pascualmg\cohete\ddd\Domain\Entity\ChatMessageRepository;
use React\Mysql\MysqlClient;
use React\Mysql\MysqlResult;
use React\Promise\PromiseInterface;
use Rx\Observable;

class ObservableMysqlChatMessageRepository implements ChatMessageRepository
{
    // La tabla se crea sola la primera vez (además de la migración), para que el chat no
    // dependa de que alguien se acuerde de migrar.
    private const SCHEMA = 'CREATE TABLE IF NOT EXISTS chat_message (
        id CHAR(36) NOT NULL PRIMARY KEY,
        sender CHAR(36) NOT NULL,
        body TEXT NOT NULL,
        created_at DATETIME NOT NULL,
        INDEX idx_chat_message_created_at (created_at)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci';

    private ?PromiseInterface $ready = null;

    public function __construct(
        private readonly MysqlClient $mysqlClient,
    ) {
    }

    private function ready(): PromiseInterface
    {
        return $this->ready ??= $this->mysqlClient->query(self::SCHEMA);
    }

    public function save(ChatMessage $message): PromiseInterface
    {
        return $this->ready()->then(fn () => $this->mysqlClient->query(
            'INSERT INTO chat_message (id, sender, body, created_at) VALUES (?, ?, ?, ?)',
            [$message->id, $message->sender, $message->body, $message->createdAt->format('Y-m-d H:i:s')]
        ))->then(fn (MysqlResult $result): bool => $result->affectedRows > 0);
    }

    public function latest(int $limit): PromiseInterface
    {
        $limit = max(1, min(200, $limit));

        return Observable::fromPromise(
            $this->ready()->then(fn () => $this->mysqlClient->query(
                "SELECT * FROM (SELECT * FROM chat_message ORDER BY created_at DESC LIMIT {$limit}) t ORDER BY created_at ASC"
            ))
        )->map(
            fn (MysqlResult $result) => array_map(
                fn (array $row) => ChatMessage::fromPrimitives($row['id'], $row['sender'], $row['body'], $row['created_at']),
                $result->resultRows
            )
        )->toPromise();
    }
}
