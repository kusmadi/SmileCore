<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Models\Student;
use Psr\Http\Message\ResponseInterface;
use SmileCore\Foundation\Version;
use SmileCore\Http\Response;
use SmileCore\View\Engine;
use Throwable;

final class HomeController
{
    public function __construct(private readonly Engine $views)
    {
    }

    public function index(): ResponseInterface
    {
        return Response::html($this->views->render('home', [
            'version' => Version::current(),
            'php' => PHP_VERSION,
            'stats' => $this->stats(),
        ]));
    }

    /**
     * Ringkasan untuk kartu statistik beranda. `null` saat database belum siap, sehingga
     * beranda tetap tampil dengan petunjuk migrate alih-alih halaman 500.
     *
     * @return array{total: int, active: int, graduated: int, classes: int}|null
     */
    private function stats(): ?array
    {
        try {
            return [
                'total' => Student::query()->count(),
                'active' => Student::query()->where('status', 'active')->count(),
                'graduated' => Student::query()->where('status', 'graduated')->count(),
                'classes' => count(array_unique(array_map(
                    static fn (mixed $value): string => (string) $value,
                    Student::query()->whereNotNull('class_room')->pluck('class_room'),
                ))),
            ];
        } catch (Throwable) {
            return null;
        }
    }
}
