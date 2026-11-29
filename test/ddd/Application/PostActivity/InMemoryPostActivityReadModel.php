<?php

namespace pascualmg\cohete\ddd\Application\PostActivity;

use DateTimeImmutable;
use pascualmg\cohete\ddd\Domain\ReadModel\PostActivity\ActivityOrder;
use pascualmg\cohete\ddd\Domain\ReadModel\PostActivity\PostActivityEntry;
use pascualmg\cohete\ddd\Domain\ReadModel\PostActivity\PostActivityReadModel;
use React\Promise\PromiseInterface;

use function React\Promise\reject;
use function React\Promise\resolve;

/** Fake en memoria del read model: mismas reglas que el SQL, sin base de datos. */
final class InMemoryPostActivityReadModel implements PostActivityReadModel
{
    /** @var array<string, PostActivityEntry> */
    public array $rows = [];
    public bool $failNext = false;

    public function upsertPost(PostActivityEntry $entry): PromiseInterface
    {
        if ($this->failNext) {
            return reject(new \RuntimeException('boom'));
        }
        $old = $this->rows[$entry->postId] ?? null;
        $this->rows[$entry->postId] = $old === null ? $entry : new PostActivityEntry(
            $entry->postId, $entry->headline, $entry->author, $entry->slug, $entry->url,
            $old->comments, $old->lastActivityAt, $entry->publishedAt,
        );
        return resolve(null);
    }

    public function removePost(string $postId): PromiseInterface
    {
        unset($this->rows[$postId]);
        return resolve(null);
    }

    public function registerComment(string $postId, DateTimeImmutable $at): PromiseInterface
    {
        if (isset($this->rows[$postId])) {
            $r = $this->rows[$postId];
            $this->rows[$postId] = new PostActivityEntry(
                $r->postId, $r->headline, $r->author, $r->slug, $r->url, $r->comments + 1, $at, $r->publishedAt,
            );
        }
        return resolve(null);
    }

    public function replaceAll(array $entries): PromiseInterface
    {
        $this->rows = [];
        foreach ($entries as $e) {
            $this->rows[$e->postId] = $e;
        }
        return resolve(null);
    }

    public function isEmpty(): PromiseInterface
    {
        return resolve($this->rows === []);
    }

    public function top(int $limit, ActivityOrder $order): PromiseInterface
    {
        return resolve(array_slice(array_values($this->rows), 0, $limit));
    }
}
