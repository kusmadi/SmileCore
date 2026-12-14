<?php

declare(strict_types=1);

namespace SmileCore\Auth\Http;

use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use SmileCore\Http\ClientIp;
use SmileCore\Http\Response;
use SmileCore\Security\Csrf;
use SmileCore\Session\Session;
use SmileCore\View\Engine;

/**
 * Shared plumbing for the auth controllers. Views are installed into the application by
 * `auth:install`, so applications can restyle them without touching package code.
 */
abstract class AuthController
{
    public function __construct(
        protected readonly Engine $views,
        protected readonly Csrf $csrf,
    ) {
    }

    /**
     * @param array<string, mixed> $data
     */
    protected function render(string $view, Session $session, array $data = [], int $status = 200): ResponseInterface
    {
        return Response::html(
            $this->views->render($view, $data + [
                'csrfField' => $this->csrf->field($session),
            ]),
            $status,
        );
    }

    /**
     * @return array<string, string>
     */
    protected function body(ServerRequestInterface $request): array
    {
        $body = $request->getParsedBody();

        if (!is_array($body)) {
            return [];
        }

        $values = [];

        foreach ($body as $key => $value) {
            if (is_string($key) && is_scalar($value)) {
                $values[$key] = (string) $value;
            }
        }

        return $values;
    }

    protected function ip(ServerRequestInterface $request): string
    {
        return ClientIp::from($request);
    }

    /**
     * Only same-host absolute paths are accepted; `//host` and full URLs are rejected to
     * prevent open redirects (blueprint §13.1 no. 10).
     */
    protected function localRedirect(string $target, int $status = 303): ResponseInterface
    {
        if (!str_starts_with($target, '/') || str_starts_with($target, '//') || str_contains($target, '\\')) {
            $target = '/';
        }

        return Response::redirect($target, $status);
    }
}
