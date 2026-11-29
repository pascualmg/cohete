<?php

declare(strict_types=1);

namespace pascualmg\cohete\ddd\Infrastructure\Console\Command;

use pascualmg\cohete\ddd\Application\PostActivity\PostActivityProjector;
use pascualmg\cohete\ddd\Infrastructure\Console\ConsoleCommand;

use function React\Async\await;

/** Reconstruye las proyecciones (read models) desde las tablas de escritura: php src/console.php projections:rebuild */
#[ConsoleCommand(name: 'projections:rebuild', description: 'Rebuild read models (post_activity) from the write tables')]
class RebuildProjectionsCommand
{
    public function __construct(private readonly PostActivityProjector $postActivity)
    {
    }

    public function __invoke(array $args): int
    {
        $count = await($this->postActivity->rebuild());
        fwrite(STDOUT, "post_activity reconstruida" . (is_int($count) ? ": {$count} posts" : " (mira el log si hubo error)") . "\n");
        return 0;
    }
}
