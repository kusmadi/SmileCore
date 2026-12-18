<?php

declare(strict_types=1);

return [
    /*
     * Model user aplikasi. Ganti bila Anda menambah relasi/accessor; kelas harus
     * memperluas SmileCore\Auth\User.
     */
    'model' => App\Models\User::class,

    /*
     * Registrasi opsional. Bila false, route /register menjawab 404 dan tidak
     * menampilkan formulir.
     */
    'registration' => {{REGISTRATION}},

    'login' => [
        'max_attempts' => 5,
        'decay_minutes' => 15,
        /*
         * Batas kegagalan per akun dari semua alamat IP. Menahan tebak password yang
         * berpindah IP; 0 mematikan batas ini. Konsekuensinya, penyerang yang tahu email
         * dapat mengunci akun itu selama jendela `decay_minutes`.
         */
        'account_max_attempts' => 20,
    ],

    'password' => [
        'min_length' => 10,
    ],

    'reset' => [
        'expires_minutes' => 60,
    ],

    /*
     * Verifikasi email. Saat aktif, pengguna yang `email_verified_at`-nya kosong tidak bisa
     * masuk sampai membuka tautan verifikasi. Aktifkan setelah registrasi dipakai, dan beri
     * user yang sudah ada `email_verified_at` agar tidak terkunci.
     */
    'verification' => [
        'enabled' => false,
        'expires_minutes' => 60,
    ],

    /*
     * "Ingat saya" di form login. Cookie berisi selector:validator; database hanya
     * menyimpan hash validator. Ganti password atau reset otomatis membatalkan semua
     * token. Matikan dengan 'enabled' => false.
     */
    'remember' => [
        'enabled' => true,
        'lifetime_days' => 30,
        'cookie' => 'smile_remember',
    ],

    /*
     * Verifikasi dua langkah (TOTP, RFC 6238). Saat aktif, pengguna bisa mendaftarkan
     * aplikasi autentikator di /two-factor; login lalu meminta kode 6 digit.
     * Secret disimpan terenkripsi dengan APP_KEY, kode pemulihan disimpan sebagai hash.
     */
    'two_factor' => [
        'enabled' => false,
        'issuer' => 'SmileCore',
        /* Toleransi jam: 1 berarti kode 30 detik sebelumnya dan berikutnya diterima. */
        'window' => 1,
        'recovery_codes' => 10,
        /* Batas waktu menyelesaikan tantangan setelah password benar. */
        'pending_minutes' => 5,
        /*
         * Pengguna dengan role `is_system` wajib mendaftarkan 2FA sebelum bisa masuk.
         * Password yang benar hanya membuka halaman pendaftaran tanpa sesi login.
         * Berlaku hanya saat `enabled` true; set false untuk mematikan kewajiban ini.
         */
        'require_system_roles' => true,
    ],

    /*
     * Daftar perangkat yang masuk. Satu baris auth_sessions ditulis per login dan dicabut
     * saat logout atau lewat /account/sessions. Baris lebih tua dari `retention_days`
     * dibersihkan berkala; sesi itu sendiri sudah kedaluwarsa jauh sebelumnya.
     */
    'sessions' => [
        'retention_days' => 30,
    ],

    /*
     * Riwayat percobaan login (berhasil/gagal) untuk halaman /account/login-history.
     * Baris lebih tua dari retention_days dibersihkan berkala.
     */
    'login_history' => [
        'retention_days' => 90,
    ],

    /*
     * OAuth/social login. Nonaktif secara default. Isi client_id/client_secret dari
     * penyedia (Google/GitHub) dan redirect URI: <app.url>/auth/oauth/<provider>/callback.
     */
    'oauth' => [
        'enabled' => false,
        'providers' => [
            'google' => [
                'client_id' => getenv('GOOGLE_CLIENT_ID') ?: '',
                'client_secret' => getenv('GOOGLE_CLIENT_SECRET') ?: '',
                'redirect_uri' => getenv('GOOGLE_REDIRECT_URI') ?: '',
            ],
            'github' => [
                'client_id' => getenv('GITHUB_CLIENT_ID') ?: '',
                'client_secret' => getenv('GITHUB_CLIENT_SECRET') ?: '',
                'redirect_uri' => getenv('GITHUB_REDIRECT_URI') ?: '',
            ],
        ],
    ],

    'redirects' => [
        'login' => '/login',
        'home' => '/',
    ],

    /*
     * Token API Bearer untuk frontend terpisah (tanpa cookie sesi).
     * Buat token: php smile api:token <email> [--abilities=...] [--days=...]
     */
    'tokens' => [
        'table' => 'api_tokens',
        /*
         * Jeda minimum (detik) antar penulisan `last_used_at` untuk token yang sama.
         * Request berikutnya dalam jendela ini tidak menulis ke database. `0` = tulis
         * setiap request.
         */
        'touch_interval' => 60,

        /*
         * Batas request per token untuk middleware `throttle.api`. Budget dipakai bersama
         * oleh semua endpoint, jadi menyebar request ke path lain tidak menambah kuota.
         */
        'rate_limit' => 120,
        'rate_limit_window' => 1,
    ],
];
