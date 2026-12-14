<?php

declare(strict_types=1);

use App\Controllers\HomeController;
use App\Controllers\StudentController;
use SmileCore\Routing\Router;

/**
 * Route web. File ini hanya mendaftarkan route; tidak ada logika bisnis di sini.
 */
return function (Router $router): void {
    $router->get('/', [HomeController::class, 'index'])->name('home');

// @bake:students begin
$router->get('/students', [StudentController::class, 'index'])->name('students.index');
$router->get('/students/create', [StudentController::class, 'create'])->name('students.create');
$router->post('/students', [StudentController::class, 'store'])->name('students.store');
$router->get('/students/{id}', [StudentController::class, 'show'])->where('id', '\d+')->name('students.show');
$router->get('/students/{id}/edit', [StudentController::class, 'edit'])->where('id', '\d+')->name('students.edit');
$router->post('/students/{id}', [StudentController::class, 'update'])->where('id', '\d+')->name('students.update');
$router->post('/students/{id}/delete', [StudentController::class, 'destroy'])->where('id', '\d+')->name('students.destroy');
// @bake:students end
};
