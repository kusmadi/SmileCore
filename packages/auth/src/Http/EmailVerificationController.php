<?php

declare(strict_types=1);

namespace SmileCore\Auth\Http;

use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use SmileCore\Auth\Auth;
use SmileCore\Auth\EmailVerification;
use SmileCore\Auth\Mail\VerificationLinkSender;
use SmileCore\Auth\RememberMe;
use SmileCore\Foundation\Application;
use SmileCore\Http\Response;
use SmileCore\Security\Csrf;
use SmileCore\Session\Session;
use SmileCore\View\Engine;

/**
 * Confirms an email address and can send the link again.
 *
 * The resend answer never says whether the address exists, so the endpoint cannot be used
 * to enumerate accounts. The route is throttled by `throttle:5,60`.
 */
final class EmailVerificationController extends AuthController
{
    public function __construct(
        private readonly EmailVerification $verification,
        private readonly VerificationLinkSender $sender,
        private readonly Application $app,
        private readonly Auth $auth,
        private readonly RememberMe $remember,
        Engine $views,
        Csrf $csrf,
    ) {
        parent::__construct($views, $csrf);
    }

    public function verify(ServerRequestInterface $request, Session $session, string $token): ResponseInterface
    {
        if (!$this->enabled()) {
            return $this->notFound();
        }

        $user = $this->verification->consume($token);

        if ($user === null) {
            return $this->page(403, 'Tautan tidak valid', 'Tautan verifikasi tidak valid atau sudah kedaluwarsa.');
        }

        return $this->localRedirect('/login?verified=1');
    }

    public function resend(ServerRequestInterface $request, Session $session): ResponseInterface
    {
        if (!$this->enabled()) {
            return $this->notFound();
        }

        $data = $this->body($request);
        $email = mb_strtolower(trim($data['email'] ?? ''));
        $class = $this->auth->userModel();
        $user = $email === '' ? null : $class::query()->where('email', $email)->first();

        if ($user instanceof \SmileCore\Auth\User && $user->isActive() && !EmailVerification::isVerified($user)) {
            $this->sender->send(
                $email,
                rtrim((string) $this->app->config('app.url', ''), '/') . '/email/verify/' . $this->verification->issue($user),
            );
        }

        return $this->render('auth.login', $session, [
            'email' => $email,
            'errors' => [],
            'rememberEnabled' => $this->remember->enabled(),
            'verificationEnabled' => true,
            'notice' => 'Jika alamat itu terdaftar dan belum terverifikasi, tautan verifikasi sudah dikirim.',
        ]);
    }

    private function enabled(): bool
    {
        return (bool) $this->app->config('auth.verification.enabled', false);
    }

    private function notFound(): ResponseInterface
    {
        return $this->page(404, 'Tidak ditemukan', 'Halaman tidak ditemukan.');
    }

    private function page(int $status, string $title, string $message): ResponseInterface
    {
        $safe = static fn (string $value): string => htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');

        return Response::html(
            '<!doctype html><html lang="id"><head><meta charset="utf-8"><title>' . $status . ' — ' . $safe($title) . '</title></head>'
            . '<body style="font-family:system-ui,sans-serif;max-width:36rem;margin:4rem auto;padding:0 1.5rem;line-height:1.6">'
            . '<h1>' . $status . ' — ' . $safe($title) . '</h1><p>' . $safe($message) . '</p>'
            . '<p><a href="/login">Kembali ke halaman masuk</a></p></body></html>',
            $status,
        );
    }
}
