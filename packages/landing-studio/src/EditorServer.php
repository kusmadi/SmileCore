<?php

declare(strict_types=1);

namespace SmileCore\LandingStudio;

use SmileCore\Exception\SmileException;

/**
 * Loopback-only section editor used by `landing:preview --edit`.
 *
 * The editor is intentionally small: one page, one JSON API, no build step. It is a
 * development tool bound to 127.0.0.1 with a per-run token, not a public admin panel.
 */
final class EditorServer
{
    public function __construct(
        private readonly LandingProject $project,
        private readonly string $token,
    ) {
    }

    public static function routerPath(): string
    {
        return dirname(__DIR__) . '/resources/editor-router.php';
    }

    /**
     * @param array<string, string> $headers
     * @return array{status: int, headers: array<string, string>, body: string}
     */
    public function handle(string $method, string $uri, string $body, array $headers = []): array
    {
        $path = parse_url($uri, PHP_URL_PATH);
        $path = is_string($path) ? $path : '/';
        $method = strtoupper($method);
        $headers = array_change_key_case($headers, CASE_LOWER);

        if ($method === 'GET' && ($path === '/' || $path === '/index.html')) {
            return $this->editor();
        }

        if ($method === 'GET' && $path === '/api/site') {
            return $this->json(200, $this->payload($this->site()));
        }

        if ($method === 'POST' && $path === '/api/site') {
            return $this->save($body, $headers);
        }

        if ($method === 'GET' && ($path === '/preview' || $path === '/preview/')) {
            $path = '/preview/index.html';
        }

        if ($method === 'GET' && str_starts_with($path, '/preview/')) {
            return $this->preview(substr($path, strlen('/preview/')));
        }

        if ($method === 'GET' && ($path === '/assets/editor.css' || $path === '/assets/editor.js')) {
            return $this->asset(basename($path));
        }

        return $this->text(404, 'Tidak ditemukan.');
    }

    /**
     * @return array{status: int, headers: array<string, string>, body: string}
     */
    private function editor(): array
    {
        $config = [
            'token' => $this->token,
            'previewBase' => '/preview/',
            'site' => $this->site()->data,
            'definitions' => SectionLibrary::definitions(),
        ];

        $html = (string) file_get_contents(dirname(__DIR__) . '/resources/editor/index.html');
        $html = strtr($html, [
            '{{config}}' => json_encode($config, JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE),
            '{{siteName}}' => htmlspecialchars($this->site()->name(), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'),
        ]);

        return $this->response(200, 'text/html; charset=utf-8', $html);
    }

    /**
     * @param array<string, string> $headers
     * @return array{status: int, headers: array<string, string>, body: string}
     */
    private function save(string $body, array $headers): array
    {
        if (!isset($headers['x-landing-token']) || !hash_equals($this->token, $headers['x-landing-token'])) {
            return $this->json(403, ['error' => 'Token editor tidak valid. Muat ulang halaman editor.']);
        }

        if (isset($headers['sec-fetch-site']) && !in_array($headers['sec-fetch-site'], ['same-origin', 'none'], true)) {
            return $this->json(403, ['error' => 'Permintaan lintas-origin ditolak.']);
        }

        $decoded = json_decode($body, true);

        if (!is_array($decoded) || !is_array($decoded['site'] ?? null)) {
            return $this->json(422, ['error' => 'Body harus JSON {"site": {...}}.']);
        }

        /** @var array<string, mixed> $data */
        $data = $decoded['site'];

        try {
            $document = $this->site()->replaceWith($data);
            $build = (new Builder($this->project))->build($document, $this->project->buildPath(), $document->baseUrl(), true);
        } catch (ConflictException $exception) {
            return $this->json(409, ['error' => $exception->getMessage()]);
        } catch (SmileException $exception) {
            return $this->json(422, ['error' => $exception->getMessage()]);
        }

        return $this->json(200, [
            'ok' => true,
            'savedAt' => gmdate('c'),
            'site' => $document->data,
            'build' => ['pages' => $build->pages, 'files' => count($build->files)],
        ]);
    }

    /**
     * @return array{status: int, headers: array<string, string>, body: string}
     */
    private function preview(string $relative): array
    {
        $relative = rawurldecode($relative);

        if (str_contains($relative, "\0") || preg_match('#(^|/)\.\.(/|$)#', $relative) === 1) {
            return $this->text(404, 'Tidak ditemukan.');
        }

        $file = $this->project->buildPath() . '/' . ltrim($relative, '/');

        if (is_dir($file)) {
            $file .= '/index.html';
        }

        if (!is_file($file)) {
            return $this->text(404, 'Halaman preview belum dibangun.');
        }

        $extension = strtolower(pathinfo($file, PATHINFO_EXTENSION));
        $types = [
            'html' => 'text/html; charset=utf-8',
            'css' => 'text/css; charset=utf-8',
            'js' => 'text/javascript; charset=utf-8',
            'json' => 'application/json; charset=utf-8',
            'svg' => 'image/svg+xml',
            'png' => 'image/png',
            'jpg' => 'image/jpeg',
            'jpeg' => 'image/jpeg',
            'webp' => 'image/webp',
            'gif' => 'image/gif',
            'ico' => 'image/x-icon',
            'xml' => 'application/xml; charset=utf-8',
            'txt' => 'text/plain; charset=utf-8',
            'woff2' => 'font/woff2',
        ];

        return $this->response(200, $types[$extension] ?? 'application/octet-stream', (string) file_get_contents($file));
    }

    /**
     * @return array{status: int, headers: array<string, string>, body: string}
     */
    private function asset(string $name): array
    {
        $file = dirname(__DIR__) . '/resources/editor/' . $name;

        if (!is_file($file)) {
            return $this->text(404, 'Tidak ditemukan.');
        }

        $type = str_ends_with($name, '.css') ? 'text/css; charset=utf-8' : 'text/javascript; charset=utf-8';

        return $this->response(200, $type, (string) file_get_contents($file));
    }

    private function site(): SiteDocument
    {
        return $this->project->site();
    }

    /**
     * @return array<string, mixed>
     */
    private function payload(SiteDocument $site): array
    {
        return [
            'site' => $site->data,
            'definitions' => SectionLibrary::definitions(),
        ];
    }

    /**
     * @param array<string, mixed> $body
     * @return array{status: int, headers: array<string, string>, body: string}
     */
    private function json(int $status, array $body): array
    {
        return $this->response($status, 'application/json; charset=utf-8', (string) json_encode($body, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));
    }

    /**
     * @return array{status: int, headers: array<string, string>, body: string}
     */
    private function text(int $status, string $body): array
    {
        return $this->response($status, 'text/plain; charset=utf-8', $body);
    }

    /**
     * @return array{status: int, headers: array<string, string>, body: string}
     */
    private function response(int $status, string $type, string $body): array
    {
        return [
            'status' => $status,
            'headers' => [
                'Content-Type' => $type,
                'Cache-Control' => 'no-store',
                'X-Content-Type-Options' => 'nosniff',
            ],
            'body' => $body,
        ];
    }
}
