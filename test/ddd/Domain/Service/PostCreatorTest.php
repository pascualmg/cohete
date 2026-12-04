<?php

namespace pascualmg\cohete\ddd\Domain\Service;

use Cohete\Bus\Message;
use Cohete\Bus\MessageBus;
use pascualmg\cohete\ddd\Domain\Entity\Post\PostMother;
use pascualmg\cohete\ddd\Domain\Entity\PostRepository;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;
use React\Promise\Deferred;

/** @covers \pascualmg\cohete\ddd\Domain\Service\PostCreator
 * @covers  \pascualmg\cohete\ddd\Domain\Service\HtmlSanitizer
 * @covers  \Cohete\Bus\Message
 * @covers  \pascualmg\cohete\ddd\Domain\Entity\Post\Post
 * @covers  \pascualmg\cohete\ddd\Domain\Entity\Post\ValueObject\ArticleBody
 * @covers  \pascualmg\cohete\ddd\Domain\Entity\Post\ValueObject\Author
 * @covers  \pascualmg\cohete\ddd\Domain\Entity\Post\ValueObject\HeadLine
 * @covers  \pascualmg\cohete\ddd\Domain\Entity\Post\ValueObject\Slug
 * @covers  \Cohete\DDD\ValueObject\AtomDateValueObject
 * @covers  \Cohete\DDD\ValueObject\StringValueObject
 * @covers  \Cohete\DDD\ValueObject\UuidValueObject
 */
class PostCreatorTest extends TestCase
{
    protected PostCreator $postCreator;
    protected PostRepository $postRepository;
    protected LoggerInterface $logger;

    public function __construct(string $name)
    {
        parent::__construct($name);
    }


    protected function setUp(): void
    {
        $this->postRepository = $this->createMock(PostRepository::class);
        $this->messageBus = $this->createMock(MessageBus::class);
        $this->logger = $this->createMock(LoggerInterface::class);


        $this->postCreator = new PostCreator(
            $this->postRepository,
            $this->messageBus,
            $this->logger
        );
    }

    public function test_given_a_post_when_create_then_is_created_and_event_is_dispatched(): void
    {
        $postToCreate = PostMother::randomValid();

        $deferred = new Deferred();
        $deferred->resolve(false);
        $this->postRepository->method('save')->willReturn(
            $deferred->promise()
        );

        $this->messageBus->expects($this->once())
            ->method('publish')
            ->with(
                new Message('domain_event.post_created', [$postToCreate])
            );

        ($this->postCreator)(
            (string)$postToCreate->id,
            (string)$postToCreate->headline,
            (string)$postToCreate->articleBody,
            (string)$postToCreate->author,
            (string)$postToCreate->datePublished
        );
    }
    public function test_the_saved_body_is_sanitized(): void
    {
        $saved = null;
        $deferred = new Deferred();
        $deferred->resolve(true);
        $this->postRepository->method('save')->willReturnCallback(function ($post) use (&$saved, $deferred) {
            $saved = $post;
            return $deferred->promise();
        });

        ($this->postCreator)(
            '8f1b1d7e-2c3a-4d5e-9f10-123456789abc',
            'Titulo',
            '<p>ok</p><img src=x onerror=alert(1)><script>alert(1)</script>',
            'Autor',
            '2026-12-04T10:00:00+00:00'
        );

        $body = (string)$saved->articleBody;
        $this->assertStringContainsString('<p>ok</p>', $body);
        $this->assertStringNotContainsString('onerror', $body);
        $this->assertStringNotContainsString('script', $body);
    }

    public function test_given_a_post_when_create_with_error_then_this_concrete_error_is_logged(): void
    {
        $postToCreate = PostMother::randomValid();

        $concreteException = new class extends \Exception
        {
            public function __construct()
            {
                parent::__construct('some error message', 0, null);
            }

        };

        $deferred = new Deferred();
        $deferred->reject($concreteException);
        $this->postRepository->method('save')->willReturn(
            $deferred->promise()
        );

        $this->logger->expects($this->once())
                ->method('error')
                ->with(
                    'Cant create the new post',
                    [$postToCreate, $concreteException]
                );

        ($this->postCreator)(
            (string)$postToCreate->id,
            (string)$postToCreate->headline,
            (string)$postToCreate->articleBody,
            (string)$postToCreate->author,
            (string)$postToCreate->datePublished
        );
    }

}
