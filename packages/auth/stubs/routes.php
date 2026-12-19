<?php

declare(strict_types=1);

use SmileCore\Auth\Http\EmailVerificationController;
use SmileCore\Auth\Http\LoginController;
use SmileCore\Auth\Http\LoginHistoryController;
use SmileCore\Auth\Http\LogoutController;
use SmileCore\Auth\Http\OAuthController;
use SmileCore\Auth\Http\PasswordController;
use SmileCore\Auth\Http\PasswordResetController;
use SmileCore\Auth\Http\ProfileController;
use SmileCore\Auth\Http\RegisterController;
use SmileCore\Auth\Http\SessionController;
use SmileCore\Auth\Http\TwoFactorChallengeController;
use SmileCore\Auth\Http\TwoFactorController;
use SmileCore\Auth\Middleware\Authenticate;
use SmileCore\Auth\Middleware\Guest;
use SmileCore\Routing\Router;

/**
 * Route authentication. Semua penulisan dilindungi CSRF oleh middleware global.
 */
return function (Router $router): void {
    $router->get('/login', [LoginController::class, 'show'])->name('login')->middleware(Guest::class);
    $router->post('/login', [LoginController::class, 'store'])
        ->name('login.store')
        ->middleware(Guest::class, 'throttle:20,1');
    $router->post('/logout', [LogoutController::class, 'destroy'])->name('logout');

    $router->get('/auth/oauth/{provider}/redirect', [OAuthController::class, 'redirect'])
        ->where('provider', '[a-z0-9_-]+')
        ->name('oauth.redirect')
        ->middleware(Guest::class, 'throttle:20,1');
    $router->get('/auth/oauth/{provider}/callback', [OAuthController::class, 'callback'])
        ->where('provider', '[a-z0-9_-]+')
        ->name('oauth.callback')
        ->middleware(Guest::class, 'throttle:20,1');

    $router->get('/forgot-password', [PasswordResetController::class, 'showRequest'])->name('password.request')->middleware(Guest::class);
    $router->post('/forgot-password', [PasswordResetController::class, 'send'])
        ->name('password.email')
        ->middleware(Guest::class, 'throttle:5,15');
    $router->get('/reset-password/{token}', [PasswordResetController::class, 'showReset'])
        ->where('token', '[A-Fa-f0-9]{64}')
        ->name('password.reset')
        ->middleware(Guest::class);
    $router->post('/reset-password', [PasswordResetController::class, 'reset'])
        ->name('password.update')
        ->middleware(Guest::class, 'throttle:10,15');

    $router->get('/register', [RegisterController::class, 'show'])->name('register')->middleware(Guest::class);
    $router->post('/register', [RegisterController::class, 'store'])
        ->name('register.store')
        ->middleware(Guest::class, 'throttle:5,15');

    $router->get('/email/verify/{token}', [EmailVerificationController::class, 'verify'])
        ->where('token', '[A-Za-z0-9_-]{20,300}\.[a-f0-9]{64}')
        ->name('verification.verify');
    $router->post('/email/verification-notification', [EmailVerificationController::class, 'resend'])
        ->name('verification.send')
        ->middleware(Guest::class, 'throttle:5,60');

    /*
     * Langkah kedua login. Tamu yang belum lolos tantangan tidak punya sesi terautentikasi.
     */
    $router->get('/two-factor-challenge', [TwoFactorChallengeController::class, 'show'])
        ->name('two-factor.challenge')
        ->middleware(Guest::class, 'throttle:10,1');
    $router->post('/two-factor-challenge', [TwoFactorChallengeController::class, 'store'])
        ->name('two-factor.challenge.store')
        ->middleware(Guest::class, 'throttle:10,1');

    /*
     * Pendaftaran wajib untuk role sistem. Tetap dalam keadaan pending: belum ada sesi
     * terautentikasi sampai kode pertama dikonfirmasi.
     */
    $router->get('/two-factor/enroll', [TwoFactorChallengeController::class, 'showEnrollment'])
        ->name('two-factor.enroll')
        ->middleware(Guest::class, 'throttle:10,1');
    $router->post('/two-factor/enroll', [TwoFactorChallengeController::class, 'storeEnrollment'])
        ->name('two-factor.enroll.store')
        ->middleware(Guest::class, 'throttle:10,1');

    /*
     * Pengaturan 2FA. Semua aksi butuh login; mematikan 2FA butuh password lagi.
     */
    $router->get('/two-factor', [TwoFactorController::class, 'show'])
        ->name('two-factor.show')
        ->middleware(Authenticate::class);
    $router->post('/two-factor/enable', [TwoFactorController::class, 'enable'])
        ->name('two-factor.enable')
        ->middleware(Authenticate::class);
    $router->post('/two-factor/confirm', [TwoFactorController::class, 'confirm'])
        ->name('two-factor.confirm')
        ->middleware(Authenticate::class);
    $router->post('/two-factor/disable', [TwoFactorController::class, 'disable'])
        ->name('two-factor.disable')
        ->middleware(Authenticate::class);
    $router->post('/two-factor/recovery-codes', [TwoFactorController::class, 'recoveryCodes'])
        ->name('two-factor.recovery-codes')
        ->middleware(Authenticate::class);

    /*
     * Perangkat yang masuk. Mencabut satu baris cukup: request berikutnya dari perangkat
     * itu ditolak saat Auth memeriksa auth_sessions.
     */
    $router->get('/account/sessions', [SessionController::class, 'index'])
        ->name('sessions.index')
        ->middleware(Authenticate::class);
    $router->post('/account/sessions/revoke', [SessionController::class, 'destroy'])
        ->name('sessions.revoke')
        ->middleware(Authenticate::class);
    $router->post('/account/sessions/revoke-others', [SessionController::class, 'destroyOthers'])
        ->name('sessions.revoke-others')
        ->middleware(Authenticate::class);

    /*
     * Profil, ubah password, dan riwayat login. Semua butuh sesi login.
     */
    $router->get('/account/profile', [ProfileController::class, 'show'])
        ->name('account.profile.show')
        ->middleware(Authenticate::class);
    $router->post('/account/profile', [ProfileController::class, 'update'])
        ->name('account.profile.update')
        ->middleware(Authenticate::class);
    $router->get('/account/password', [PasswordController::class, 'show'])
        ->name('account.password.show')
        ->middleware(Authenticate::class);
    $router->post('/account/password', [PasswordController::class, 'update'])
        ->name('account.password.update')
        ->middleware(Authenticate::class);
    $router->get('/account/login-history', [LoginHistoryController::class, 'index'])
        ->name('login-history.index')
        ->middleware(Authenticate::class);

    /* ui-routes */
};
