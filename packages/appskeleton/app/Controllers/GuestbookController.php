<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Exceptions\ValidationException;
use App\Services\Guestbook;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use SmileCore\Http\Response;
use SmileCore\Security\Csrf;
use SmileCore\Session\Session;
use SmileCore\View\Engine;

final class GuestbookController
{
    public function __construct(
        private readonly Guestbook $guestbook,
        private readonly Engine $views,
        private readonly Csrf $csrf,
    ) {
    }

    public function index(Session $session): ResponseInterface
    {
        return $this->render($session);
    }

    public function store(ServerRequestInterface $request, Session $session): ResponseInterface
    {
        $body = $request->getParsedBody();
        $body = is_array($body) ? $body : [];

        $name = is_string($body['name'] ?? null) ? $body['name'] : '';
        $message = is_string($body['message'] ?? null) ? $body['message'] : '';

        try {
            $this->guestbook->add($name, $message);
        } catch (ValidationException $exception) {
            return $this->render($session, [
                'errors' => $exception->errors,
                'old' => ['name' => $name, 'message' => $message],
            ], 422);
        }

        return Response::redirect('/tamu', 303);
    }

    public function destroy(string $id): ResponseInterface
    {
        $this->guestbook->delete($id);

        return Response::redirect('/tamu', 303);
    }

    /**
     * @param array<string, mixed> $state
     */
    private function render(Session $session, array $state = [], int $status = 200): ResponseInterface
    {
        return Response::html($this->views->render('guestbook.index', $state + [
            'entries' => $this->guestbook->all(),
            'errors' => [],
            'old' => [],
            'csrfField' => $this->csrf->field($session),
            'sessionId' => $session->id(),
        ]), $status);
    }
}
