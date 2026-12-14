<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Exceptions\ValidationException;
use App\Services\StudentService;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use SmileCore\Http\Response;
use SmileCore\Security\Csrf;
use SmileCore\Session\Session;
use SmileCore\View\Engine;

/**
 * CRUD web hasil `smile bake crud`. Semua penulisan lewat service (validasi + persistence).
 */
final class StudentController
{
    public function __construct(
        private readonly StudentService $service,
        private readonly Engine $views,
        private readonly Csrf $csrf,
    ) {
    }

    public function index(ServerRequestInterface $request, Session $session): ResponseInterface
    {
        $filters = $request->getQueryParams();
        $page = max(1, (int) ($filters['page'] ?? 1));

        return $this->render('students.index', $session, [
            'page' => $this->service->paginate($filters, $page),
            'filters' => $filters,
            'search' => (string) ($filters['q'] ?? ''),
        ]);
    }

    public function create(Session $session): ResponseInterface
    {
        return $this->form('students.create', $session, [], [], '/students', 200);
    }

    public function store(ServerRequestInterface $request, Session $session): ResponseInterface
    {
        $data = $this->body($request);

        try {
            $this->service->create($data);
        } catch (ValidationException $exception) {
            return $this->form('students.create', $session, $data, $exception->errors, '/students', 422);
        }

        return Response::redirect('/students', 303);
    }

    public function show(string $id, Session $session): ResponseInterface
    {
        return $this->render('students.show', $session, [
            'row' => $this->service->find((int) $id)->toArray(),
        ]);
    }

    public function edit(string $id, Session $session): ResponseInterface
    {
        return $this->form(
            'students.edit',
            $session,
            $this->service->find((int) $id)->toArray(),
            [],
            '/students/' . $id,
            200,
        );
    }

    public function update(string $id, ServerRequestInterface $request, Session $session): ResponseInterface
    {
        $model = $this->service->find((int) $id);
        $data = $this->body($request);

        try {
            $this->service->update($model, $data);
        } catch (ValidationException $exception) {
            return $this->form('students.edit', $session, $data, $exception->errors, '/students/' . $id, 422);
        }

        return Response::redirect('/students', 303);
    }

    public function destroy(string $id): ResponseInterface
    {
        $this->service->delete($this->service->find((int) $id));

        return Response::redirect('/students', 303);
    }

    /**
     * @param array<string, mixed> $row
     * @param array<string, string> $errors
     */
    private function form(string $view, Session $session, array $row, array $errors, string $action, int $status): ResponseInterface
    {
        return $this->render($view, $session, [
            'row' => $row,
            'errors' => $errors,
            'action' => $action,
            'submitLabel' => $row === [] ? 'Simpan' : 'Perbarui',
        ], $status);
    }

    /**
     * @param array<string, mixed> $data
     */
    private function render(string $view, Session $session, array $data, int $status = 200): ResponseInterface
    {
        return Response::html($this->views->render($view, $data + [
            'csrfField' => $this->csrf->field($session),
        ]), $status);
    }

    /**
     * @return array<string, mixed>
     */
    private function body(ServerRequestInterface $request): array
    {
        $body = $request->getParsedBody();

        return is_array($body) ? $body : [];
    }
}
