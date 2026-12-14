<?php

declare(strict_types=1);

namespace App\Providers;

use SmileCore\Foundation\ServiceProvider;

/**
 * Titik ekstensi untuk binding milik aplikasi.
 *
 * Guestbook sekarang di-autowire: model memakai connection resolver dari
 * DatabaseServiceProvider, jadi tidak ada lagi path file JSON yang di-inject.
 */
final class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
    }
}
