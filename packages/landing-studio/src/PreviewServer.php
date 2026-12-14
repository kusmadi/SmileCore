<?php

declare(strict_types=1);

namespace SmileCore\LandingStudio;

use SmileCore\Exception\SmileException;

/**
 * Builds and serves the static preview used by `landing:preview`.
 *
 * Without `--edit` it is a plain read-only static server for landing/build. With
 * `--edit` it routes every request through EditorServer, which is bound to a loopback
 * address and protected by a random per-run token.
 */
final class PreviewServer
{
    public function __construct(
        private readonly LandingProject $project,
        private readonly string $host = '127.0.0.1',
        private readonly int $port = 8124,
        private readonly bool $editor = false,
        private readonly string $token = '',
    ) {
    }

    public static function generateToken(): string
    {
        return bin2hex(random_bytes(16));
    }

    public function isEditor(): bool
    {
        return $this->editor;
    }

    public function url(): string
    {
        $host = str_contains($this->host, ':') ? '[' . $this->host . ']' : $this->host;

        return sprintf('http://%s:%d/', $host, $this->port);
    }

    public function docRoot(): string
    {
        return $this->project->buildPath();
    }

    public function router(): ?string
    {
        return $this->editor ? EditorServer::routerPath() : null;
    }

    /**
     * @return list<string>
     */
    public function command(): array
    {
        $command = ['php', '-S', $this->host . ':' . $this->port, '-t', $this->docRoot()];
        $router = $this->router();

        if ($router !== null) {
            $command[] = $router;
        }

        return $command;
    }

    /**
     * @return array<string, string>
     */
    public function environment(): array
    {
        $inherited = getenv();

        if (!is_array($inherited)) {
            $inherited = [];
        }

        if (!$this->editor) {
            return $inherited;
        }

        $autoload = $this->project->root . '/vendor/autoload.php';

        if (!is_file($autoload)) {
            throw new SmileException(sprintf(
                'Autoload "%s" tidak ditemukan. Jalankan composer install terlebih dahulu.',
                $autoload,
            ));
        }

        return array_merge($inherited, [
            'LANDING_AUTOLOAD' => $autoload,
            'LANDING_ROOT' => $this->project->root,
            'LANDING_TOKEN' => $this->token,
        ]);
    }

    /**
     * Runs the PHP built-in server in the foreground until the user stops it.
     */
    public function run(): int
    {
        $descriptors = [
            0 => STDIN,
            1 => STDOUT,
            2 => STDERR,
        ];

        $process = proc_open($this->command(), $descriptors, $pipes, $this->project->root, $this->environment());

        if (!is_resource($process)) {
            return 1;
        }

        return proc_close($process);
    }
}
