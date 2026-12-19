<?php

declare(strict_types=1);

use App\Http\Middleware\RequireApiToken;
use SmileCore\Routing\Router;
use App\Http\Api\V1\StudentController;

return function (Router $router): void {

// @bake:students-api begin
$router->get('/api/v1/students', [StudentController::class, 'index'])->name('api.students.index');
$router->post('/api/v1/students', [StudentController::class, 'store'])->middleware(RequireApiToken::class)->name('api.students.store');
$router->get('/api/v1/students/{id}', [StudentController::class, 'show'])->where('id', '\d+')->name('api.students.show');
$router->post('/api/v1/students/{id}', [StudentController::class, 'update'])->where('id', '\d+')->middleware(RequireApiToken::class)->name('api.students.update');
$router->delete('/api/v1/students/{id}', [StudentController::class, 'destroy'])->where('id', '\d+')->middleware(RequireApiToken::class)->name('api.students.destroy');
// @bake:students-api end
};
