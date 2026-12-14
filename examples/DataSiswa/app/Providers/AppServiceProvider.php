<?php

declare(strict_types=1);

namespace App\Providers;

use SmileCore\Foundation\ServiceProvider;

/**
 * Titik ekstensi untuk binding milik aplikasi.
 *
 * Model di-autowire: model memakai connection resolver dari
 * DatabaseServiceProvider, jadi tidak ada path file yang perlu di-inject.
 */
final class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
    }
}
