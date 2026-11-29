<?php

namespace pascualmg\cohete\ddd\Domain\Entity;

use pascualmg\cohete\ddd\Domain\Entity\Chat\ChatMessage;
use React\Promise\PromiseInterface;

interface ChatMessageRepository
{
    /** @return PromiseInterface<bool> */
    public function save(ChatMessage $message): PromiseInterface;

    /** Los últimos $limit mensajes, del más viejo al más nuevo. @return PromiseInterface<list<ChatMessage>> */
    public function latest(int $limit): PromiseInterface;
}
