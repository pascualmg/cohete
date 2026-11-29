<?php

namespace pascualmg\cohete\ddd\Infrastructure\WebSocket;

use Cohete\Helper\ExceptionTo;
use pascualmg\cohete\ddd\Domain\Entity\Chat\ChatMessage;
use pascualmg\cohete\ddd\Domain\Entity\ChatMessageRepository;
use Psr\Log\LoggerInterface;
use Ramsey\Uuid\Uuid;
use Ratchet\ConnectionInterface;
use Ratchet\MessageComponentInterface;

/**
 * El chat en tiempo real del blog. Anónimo y persistente:
 *  - al conectar, te llegan los últimos mensajes (con `history: true`);
 *  - cada mensaje se guarda y se reparte al resto de conectados.
 * Si la base de datos falla, el chat sigue funcionando en vivo (solo se pierde la memoria).
 */
class Chat implements MessageComponentInterface
{
    private const HISTORY = 50;

    private ConnectionPool $connectionPool;

    public function __construct(
        private readonly ChatMessageRepository $messages,
        private readonly LoggerInterface $logger,
    ) {
        $this->connectionPool = new ConnectionPool();
    }

    public function onOpen(ConnectionInterface $conn): void
    {
        $this->connectionPool->add($conn);

        $this->messages->latest(self::HISTORY)->then(
            function (array $history) use ($conn): void {
                foreach ($history as $message) {
                    $conn->send(json_encode([...$message->jsonSerialize(), 'history' => true], JSON_THROW_ON_ERROR));
                }
            },
            fn (\Throwable $e) => $this->logger->error('chat: no se pudo leer el historial', ExceptionTo::arrayWithShortTrace($e))
        );
    }

    public function onClose(ConnectionInterface $conn): void
    {
        $this->connectionPool->remove($conn);
    }

    public function onError(ConnectionInterface $conn, \Exception $e): void
    {
        $this->logger->warning('chat: error en una conexión', ExceptionTo::arrayWithShortTrace($e));
        $conn->close();
    }

    public function onMessage(ConnectionInterface $from, $msg): void
    {
        $message = ChatMessage::write(
            Uuid::uuid4()->toString(),
            $this->connectionPool->getUuid($from)->toString(),
            (string) $msg,
        );
        if ($message === null) {
            return;
        }

        $this->connectionPool->sendToAll($message->jsonSerialize(), $from);

        $this->messages->save($message)->then(
            null,
            fn (\Throwable $e) => $this->logger->error('chat: no se pudo guardar un mensaje', ExceptionTo::arrayWithShortTrace($e))
        );
    }
}
