<?php

declare(strict_types=1);

use SmileCore\Http\Middleware\HandleCors;
use SmileCore\Http\Middleware\RequestId;
use SmileCore\Http\Middleware\RequestSizeLimit;
use SmileCore\Http\Middleware\SecurityHeaders;
use SmileCore\Http\Middleware\StartSession;
use SmileCore\Http\Middleware\TrustProxies;
use SmileCore\Http\Middleware\VerifyCsrfToken;

/*
 * Gabungkan TRUSTED_PROXIES dari .env dengan cloudflare-proxies.txt yang dibuat
 * `php smile proxy:cloudflare --write` (satu CIDR per baris, baris `#` diabaikan).
 */
$trustedProxies = array_map('trim', explode(',', (string) env('TRUSTED_PROXIES', '')));
$cloudflareFile = __DIR__ . '/cloudflare-proxies.txt';

if (is_file($cloudflareFile)) {
    foreach (file($cloudflareFile, FILE_IGNORE_NEW_LINES) ?: [] as $line) {
        $trustedProxies[] = trim($line);
    }
}

$trustedProxies = array_values(array_unique(array_filter(
    $trustedProxies,
    static fn (string $proxy): bool => $proxy !== '' && !str_starts_with($proxy, '#'),
)));

return [
    /*
     * Middleware global, dijalankan berurutan: yang pertama paling luar.
     * RequestId dan SecurityHeaders harus paling luar agar header dan kode korelasi
     * tetap ada pada respons error. StartSession harus sebelum VerifyCsrfToken.
     *
     * Access log per request bersifat opt-in: tambahkan
     * \SmileCore\Http\Middleware\RequestLog::class setelah RequestId untuk menulis
     * storage/logs/request.log (method, path, status, durasi, request_id, ip).
     */
    'middleware' => [
        TrustProxies::class,
        RequestId::class,
        SecurityHeaders::class,
        RequestSizeLimit::class,
        HandleCors::class,
        StartSession::class,
        VerifyCsrfToken::class,
    ],

    /*
     * Daftar proxy tepercaya untuk header X-Forwarded-Proto dan X-Forwarded-For:
     * alamat IP atau CIDR, IPv4/IPv6. Isi hanya alamat proxy Anda (mis. Cloudflare,
     * load balancer, Nginx lokal). Kosong berarti header diabaikan. Tanpa daftar ini,
     * request HTTPS yang diteruskan proxy terlihat sebagai HTTP (cookie Secure dan HSTS
     * mati), dan rate limit memakai alamat proxy. Isi lewat TRUSTED_PROXIES di .env,
     * dipisah koma.
     *
     * Untuk Cloudflare, jangan menyalin rentangnya dengan tangan: jalankan
     * `php smile proxy:cloudflare --write`. Command itu mengisi cloudflare-proxies.txt
     * (satu CIDR per baris) dengan daftar resmi, dan file itu digabung di sini.
     */
    'trusted_proxies' => $trustedProxies,

    /*
     * File route yang dimuat saat aplikasi boot. Masing-masing mengembalikan
     * closure yang menerima instance Router.
     */
    'routes' => [
        'routes/web.php',
    ],
];
