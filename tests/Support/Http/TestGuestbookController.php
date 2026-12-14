<?php

declare(strict_types=1);

namespace SmileCore\Tests\Support\Http;

use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use RuntimeException;
use SmileCore\Http\Response;
use SmileCore\Security\Csrf;
use SmileCore\Session\Session;
use SmileCore\View\Engine;

final class TestGuestbookController
{
    /**
     * @var list<array{name: string, message: string}>
     */
    public static array $entries = [];

    public function __construct(
        private readonly Engine $views,
        private readonly Csrf $csrf,
    ) {
    }

    public function index(Session $session): ResponseInterface
    {
        return Response::html($this->views->render('guestbook.index', [
            'entries' => self::$entries,
            'csrfField' => $this->csrf->field($session),
            'errors' => [],
        ]));
    }

    public function store(ServerRequestInterface $request): ResponseInterface
    {
        $body = $request->getParsedBody();
        $body = is_array($body) ? $body : [];

        self::$entries[] = [
            'name' => is_string($body['name'] ?? null) ? $body['name'] : '',
            'message' => is_string($body['message'] ?? null) ? $body['message'] : '',
        ];

        return Response::redirect('/tamu', 303);
    }

    public function show(string $id): ResponseInterface
    {
        return Response::text('user ' . $id);
    }

    public function boom(): ResponseInterface
    {
        throw new RuntimeException('detail rahasia yang tidak boleh bocor');
    }
}
