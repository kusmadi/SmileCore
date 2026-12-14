<?php

declare(strict_types=1);

use App\Controllers\GuestbookController;
use App\Controllers\HomeController;
use SmileCore\Routing\Router;

/**
 * Route web. File ini hanya mendaftarkan route; tidak ada logika bisnis di sini.
 */
return function (Router $router): void {
    $router->get('/', [HomeController::class, 'index'])->name('home');

    $router->get('/tamu', [GuestbookController::class, 'index'])->name('guestbook.index');
    $router->post('/tamu', [GuestbookController::class, 'store'])->name('guestbook.store');
    $router->post('/tamu/{id}/delete', [GuestbookController::class, 'destroy'])
        ->where('id', '\d+')
        ->name('guestbook.destroy');
};
