<?php

namespace pascualmg\cohete\ddd\Infrastructure\Service;

use React\ChildProcess\Process;
use React\EventLoop\Loop;
use React\Promise\Deferred;
use React\Promise\PromiseInterface;

use function React\Promise\reject;

class OrgToHtmlConverter
{
    private string $pandocPath;

    public function __construct(?string $pandocPath = null, private float $timeoutSeconds = 20.0)
    {
        $this->pandocPath = $pandocPath ?? ($_ENV['PANDOC_PATH'] ?? 'pandoc');
    }

    /**
     * Convierte org -> HTML con pandoc SIN bloquear el event loop
     * (react/child-process). Rechaza si pandoc sale con codigo != 0, no
     * arranca o no responde en $timeoutSeconds (se mata el proceso).
     *
     * @return PromiseInterface<string>
     */
    public function convert(string $orgContent): PromiseInterface
    {
        $deferred = new Deferred();
        $stdout = '';
        $stderr = '';
        $settled = false;

        $process = new Process(
            'exec ' . implode(' ', array_map('escapeshellarg', [$this->pandocPath, '--sandbox', '-f', 'org', '-t', 'html']))
        );

        try {
            $process->start();
        } catch (\Throwable $e) {
            return reject(new \RuntimeException('Failed to start pandoc: ' . $e->getMessage(), 0, $e));
        }

        $timer = Loop::addTimer($this->timeoutSeconds, function () use ($process, $deferred, &$settled): void {
            if ($settled) {
                return;
            }
            $settled = true;
            $process->terminate(SIGKILL);
            $deferred->reject(new \RuntimeException(
                "pandoc timed out after {$this->timeoutSeconds}s and was killed"
            ));
        });

        $process->stdout->on('data', function (string $chunk) use (&$stdout): void {
            $stdout .= $chunk;
        });
        $process->stderr->on('data', function (string $chunk) use (&$stderr): void {
            $stderr .= $chunk;
        });

        $process->on('exit', function (?int $exitCode) use ($timer, $deferred, &$settled, &$stdout, &$stderr): void {
            Loop::cancelTimer($timer);
            if ($settled) {
                return;
            }
            $settled = true;
            if ($exitCode !== 0) {
                $deferred->reject(new \RuntimeException("pandoc failed (exit " . ($exitCode ?? 'signal') . "): $stderr"));
                return;
            }
            $deferred->resolve($stdout);
        });

        $process->stdin->end($orgContent);

        return $deferred->promise();
    }

    public function extractMetadata(string $orgContent): array
    {
        $title = '';
        $author = '';
        $date = '';
        $slug = '';

        foreach (explode("\n", $orgContent) as $line) {
            if (preg_match('/^#\+TITLE:\s*(.+)$/i', $line, $m)) {
                $title = trim($m[1]);
            } elseif (preg_match('/^#\+AUTHOR:\s*(.+)$/i', $line, $m)) {
                $author = trim($m[1]);
            } elseif (preg_match('/^#\+DATE:\s*(.+)$/i', $line, $m)) {
                $date = trim($m[1]);
            } elseif (preg_match('/^#\+SLUG:\s*(.+)$/i', $line, $m)) {
                $slug = trim($m[1]);
            }
        }

        return [
            'title' => $title ?: 'Untitled',
            'author' => $author ?: 'pascualmg',
            'date' => $date ?: (new \DateTimeImmutable())->format(\DateTimeInterface::ATOM),
            'slug' => $slug !== '' ? $slug : null,
        ];
    }
}
