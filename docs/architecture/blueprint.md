# SmileCore — Architecture Blueprint (PHASE 0)

**Produk:** SmileCore · **Pemilik:** SmileCodes Teknologi Indonesia
**Dokumen:** Architecture Blueprint & Technical Specification (output PHASE 0)
**Versi dokumen:** 1.0 — *disetujui 28 November 2026*
**Status:** Disetujui. Keputusan D1–D20 dikonfirmasi (§18). Implementasi dimulai di PHASE 1.

---

## 0. Ringkasan Eksekutif

SmileCore dibangun sebagai **monorepo berisi package Composer** dengan satu inti kecil (`smilecore/framework`) dan lapisan opsional di atasnya (CLI, Bake, Auth, Aurora UI, UI Generator, Landing Studio). Aplikasi seperti SuperSMA hanya bergantung pada package, tidak pernah menyentuh source inti. SmileCore sendiri adalah advanced web framework, bukan aplikasi web/CMS/app builder; contoh dan skeleton hanya artefak belajar/uji (ADR-0015, D22).

Tiga keputusan yang membentuk seluruh blueprint:

1. **Inti sekecil mungkin, sisanya opsional.** Framework wajib berjalan dengan PHP + PDO saja. Setiap dependency non-esensial adalah `suggest`/package terpisah, bukan `require` di inti.
2. **Shared hosting adalah target kelas satu, VPS adalah jalur upgrade.** Tidak ada daemon, Redis, Node.js runtime, atau WebSocket yang diwajibkan. Semua kapabilitas VPS bersifat adapter.
3. **Generator (Bake/UI/Auth/Landing) menghasilkan kode aplikasi biasa, bukan sihir runtime.** Kode hasil generate harus bisa dibaca, diubah developer, dan tetap jalan setelah framework di-upgrade.

**Baseline teknis (ringkas):** PHP ≥ 8.4.1 (CI 8.4 dan 8.5; 8.6 job eksperimental *forward compatibility*; ADR-0018), MariaDB 10.6+/MySQL 8.0+, Composer 2, PSR-4/PSR-3/PSR-7/PSR-11/PSR-15, Svelte 5 + TypeScript + Vite + Tailwind sebagai *first-party adapter* (bukan kewajiban).

---

## 1. Ruang Lingkup dan Batasan PHASE 0

**Termasuk dalam dokumen ini:**

- Arsitektur sistem dan alur request/CLI.
- Batas package, namespace, dan public API.
- Struktur direktori final (monorepo, skeleton aplikasi, layout deployment).
- Audit dependency + lisensi + baseline PHP/ekstensi.
- Spesifikasi CLI, Bake, Auth/RBAC, Aurora UI, UI Generator, Landing Studio.
- Security architecture dan testing strategy.
- Deployment & educational documentation plan.
- Daftar keputusan yang membutuhkan persetujuan pemilik produk.

**Tidak termasuk (sengaja):** kode implementasi, skema database final per aplikasi, angka benchmark, isi dokumentasi pengguna, desain visual final Aurora (hanya token & inventaris komponen).

**Aturan main PHASE 0 → PHASE 1:** tidak ada satu baris kode framework ditulis sebelum bagian **§18 Daftar Keputusan** dijawab (minimal D1–D10). Keputusan yang tidak dijawab akan memakai rekomendasi default yang ditandai.

---

## 2. Arsitektur Sistem

### 2.1 Diagram lapisan

```text
┌──────────────────────────────────────────────────────────────────────────────┐
│                                 CLIENTS                                       │
│  Browser (Svelte 5 / server-rendered HTML)   Mobile app   Integrasi/3rd party │
└───────────────┬──────────────────────────────────────────┬───────────────────┘
                │ HTTP                                      │ HTTP (JSON)
┌───────────────▼──────────────────────────────────────────▼───────────────────┐
│                          PUBLIC ROOT  (public/index.php)                      │
│                   front controller tunggal · tidak ada logika bisnis          │
└───────────────┬───────────────────────────────────────────────────────────────┘
                │
┌───────────────▼───────────────────────────────────────────────────────────────┐
│  HTTP LAYER (PSR-7 / PSR-15)                                                  │
│  Request · Response · Router · RouteGroup · Middleware Pipeline · Session     │
│  Cookie · ContentNegotiation · JSON/File/Redirect response · CSRF             │
├───────────────────────────────────────────────────────────────────────────────┤
│  APPLICATION LAYER                                                            │
│  Controller (tipis)  →  FormRequest (validasi)  →  Service (logika bisnis)    │
│                              ↓                                                │
│                        Policy / Gate  (otorisasi)                              │
│                              ↓                                                │
│                        Event Dispatcher  →  Listener / Subscriber             │
├───────────────────────────────────────────────────────────────────────────────┤
│  DOMAIN & PERSISTENCE LAYER                                                   │
│  Model/ORM · Relationship · QueryBuilder · Migration · Seeder · Factory        │
│  Transaction Manager · Paginator · Casting · Scope                             │
│  ── semua akses SQL melalui PDO prepared statement ──                          │
├───────────────────────────────────────────────────────────────────────────────┤
│  INFRASTRUCTURE ADAPTERS (opsional, dapat di-swap)                            │
│  Cache (file|db|array|redis) · Queue (sync|database) · Storage (local|s3)     │
│  Mail (native|smtp|api) · Log (file|stderr|psr3) · Notification (db|mail|wa)  │
│  Scheduler (cron tick)                                                        │
├───────────────────────────────────────────────────────────────────────────────┤
│  KERNEL & FOUNDATION                                                          │
│  Application · Container (PSR-11) · Config · Env · ServiceProvider            │
│  ExceptionHandler · ErrorHandler · PathResolver · Bootstrap                   │
└───────────────┬───────────────────────────────────────────────────────────────┘
                │
┌───────────────▼───────────────────────────────────────────────────────────────┐
│  RUNTIME EXTERNALS                                                            │
│  MariaDB/MySQL (wajib) · Filesystem (wajib) · SMTP · Redis · S3 · Webhook     │
└───────────────────────────────────────────────────────────────────────────────┘
```

Prinsip lapisan: **arah dependensi hanya ke bawah**. Controller tidak pernah memanggil PDO langsung; Model tidak pernah memanggil `$_POST`; Middleware tidak berisi logika bisnis.

### 2.2 Alur satu request (happy path)

```text
public/index.php
  → Application::boot()               # Env, Config, Container, Provider
  → Kernel::handle(Request)
      → global middleware (TrustedProxy? → RequestId → SecurityHeaders → Session
                            → CSRF (non-GET) → RateLimit → Locale)
      → Router::dispatch()            # match method + path (+ host, opsional)
      → route middleware (auth → can:permission → throttle)
      → Controller@action
          → FormRequest::validate()   # 422 + error bag bila gagal
          → Service::execute()        # transaction, event, return DTO/Model
      → Response (HTML view | JSON | redirect | file)
  → Kernel::terminate()               # flush queue sync?, log, session close
```

Error di titik mana pun → `ExceptionHandler` → (dev: detail + request ID; prod: halaman/JSON aman + request ID). Tidak ada `echo`, `die`, atau output sebelum response object.

### 2.3 Peta package & dependensi

```text
                       smilecore/framework   (inti; tanpa UI, tanpa CLI wajib)
                        ▲      ▲       ▲
        ┌───────────────┘      │       └────────────────┐
smilecore/cli            smilecore/auth          smilecore/landing-studio
   ▲     ▲                     ▲                          ▲
   │     └── smilecore/smile ───┘                          │
   │              ▲                                       │
   │        smilecore/ui-generator ───────────────────────┘
   │              ▲
   └──── smilecore/app (skeleton)  ──require──► theme-*  +  starter-*
                                                (aset & tampilan, tanpa logika bisnis)
```

Aturan: `framework` **tidak** bergantung pada package lain di ekosistem. `smile` boleh bergantung pada `cli` + `framework`. Theme/starter **tidak boleh** di-require oleh framework; hanya oleh aplikasi.

### 2.4 Model eksekusi di server

| Mode | Yang berjalan | Wajib? |
|---|---|---|
| Shared hosting klasik | PHP-FPM/Apache + MariaDB + cron | Ya (target utama) |
| VPS kecil | PHP-FPM + Nginx + MariaDB + cron + (opsional) Redis | Jalur upgrade |
| VPS dengan worker | + queue worker persisten, scheduler | Opsional |
| Static frontend hasil build | Nginx/Apache menyajikan `public/assets` | Opsional |

Tidak ada Node.js, Docker, atau daemon yang diwajibkan pada runtime produksi.

---

## 3. Struktur Direktori Final

### 3.1 Monorepo pengembangan SmileCore

Satu repository untuk seluruh ekosistem inti; setiap folder `packages/*` adalah package Composer mandiri yang **siap di-split** ke repo sendiri tanpa refactor.

```text
smilecore/                                  # monorepo (bukan repo aplikasi)
├── composer.json                           # root dev workspace: autoload-dev, script, path repos
├── packages/
│   ├── framework/                          # smilecore/framework  (inti)
│   │   ├── src/
│   │   │   ├── Kernel/                     # Application, Bootstrap, Kernel, Paths
│   │   │   ├── Container/                  # Container (PSR-11), Binding, Provider
│   │   │   ├── Config/                     # Repository, Loader, Cache
│   │   │   ├── Env/                        # Env, DotenvAdapter
│   │   │   ├── Http/                       # Request, Response, Kernel, Cookie, Session
│   │   │   │   └── Middleware/             # csrf, auth, can, cors, ratelimit, headers,
│   │   │   │                               # maintenance, locale, requestid, logging
│   │   │   ├── Routing/                    # Router, Route, RouteGroup, UrlGenerator, Dispatcher
│   │   │   ├── Controller/                 # Controller base, ArgumentResolver
│   │   │   ├── Validation/                 # Validator, Rule objects, ErrorBag, FormRequest
│   │   │   ├── Database/
│   │   │   │   ├── Connection/             # PDO manager, Pool-free, Transaction
│   │   │   │   ├── Query/                  # QueryBuilder, Grammar(MySql), Expression
│   │   │   │   ├── Orm/                    # Model, Builder, Collection, Relation/*, Casts/*
│   │   │   │   ├── Schema/                 # Blueprint, Introspector (information_schema)
│   │   │   │   ├── Migration/              # Migrator, Repository, Migration base
│   │   │   │   ├── Seeder/ · Factory/
│   │   │   ├── Events/                     # Dispatcher, Listener, Subscriber
│   │   │   ├── Queue/                      # SyncDriver, DatabaseDriver, Job
│   │   │   ├── Cache/                      # CacheManager, Array/File/Database/Redis store
│   │   │   ├── Log/                        # Logger (PSR-3), Channel, Redactor
│   │   │   ├── Storage/                    # LocalAdapter, S3Adapter, UploadedFile
│   │   │   ├── Security/                   # Hash, Csrf, Signer, Encrypter, RateLimiter,
│   │   │   │                               # UploadGuard, RedirectGuard, SecurityHeaders
│   │   │   ├── Auth/                       # Authenticator, Guard/SessionGuard, UserProvider
│   │   │   ├── Authorization/              # Gate, Policy, PermissionRegistry
│   │   │   ├── View/                       # Engine(PHP native), ViewFactory, Helpers
│   │   │   ├── Translation/                # Translator, Locale
│   │   │   ├── Support/                    # Str, Arr, Collection, Str/Random, Clock, Result
│   │   │   └── Exception/                  # Handler, Renderer, hierarchy exception
│   │   ├── config/                         # default config (framework)
│   │   ├── resources/stubs/                # stub minimal untuk make:* di framework
│   │   └── composer.json
│   ├── cli/                                # smilecore/cli
│   │   ├── bin/smile                       # entrypoint executable
│   │   ├── src/Command/                    # Command Registry + command per domain
│   │   ├── src/Output/                     # Table, Progress, Prompt, Styler
│   │   └── src/Support/                    # ExitCode, Signal, DryRun, Confirmation
│   ├── smile/                              # smilecore/smile
│   │   ├── src/Generator/                  # Model, Controller, Service, Migration, Seeder,
│   │   │                                   # Factory, Request, Crud, ApiResource, Relation
│   │   ├── src/Stub/                       # stub per generator (versioned)
│   │   ├── src/Schema/                     # FieldDefinition, FieldSet, Introspector mapper
│   │   ├── src/Writer/                     # FileWriter, ConflictGuard, Backup, Manifest
│   │   └── src/Introspection/              # table→field→rule→input mapping
│   ├── auth/                               # smilecore/auth (installer + fitur)
│   │   ├── src/Installer/                  # AuthInstaller, FeatureSet, Presets
│   │   ├── src/Http/                       # Login/Register/Reset/Verify/Profile controller
│   │   ├── src/TwoFactor/ · src/Rbac/
│   │   ├── database/migrations/            # migration auth & rbac (dapat di-publish)
│   │   ├── resources/views/                # server-rendered auth views
│   │   └── resources/frontend/             # Svelte 5 auth pages (opsional --ui)
│   ├── ui-generator/                       # smilecore/ui-generator
│   │   ├── src/Generator/                  # Admin, Dashboard, CrudUi, Form, Navigation
│   │   └── src/Stub/                       # stub Svelte 5 + shadcn-svelte style
│   ├── landing-studio/                     # smilecore/landing-studio
│   │   ├── src/Model/                      # Page, Section, Revision, Asset, FormSubmission
│   │   ├── src/Section/                    # SectionRegistry + schema per section
│   │   ├── src/Editor/                     # editor service (bukan UI)
│   │   ├── src/Build/                      # StaticBuilder, Sitemap, Robots, Seo
│   │   └── src/Publish/                    # Publisher, VersionStore, Rollback
│   ├── testing/                            # smilecore/testing (TestCase, DatabaseTrait, Fakes)
│   ├── theme-aurora/                       # smilecore/theme-aurora (design system + preset)
│   │   ├── tokens/                         # design tokens (JSON → CSS variables)
│   │   ├── src/                            # Svelte 5 components (lib)
│   │   └── dist/                           # build assets (dipakai PHP, tanpa Node di server)
│   ├── appskeleton/                        # smilecore/app (template create-project)
│   ├── starter-auth/ · starter-rbac/ · starter-api/ · starter-cms/
│   └── theme-admin-pro/ · theme-minimal/ … # tema tambahan (fase lanjut)
├── examples/                               # aplikasi contoh yang benar-benar jalan
│   ├── buku-tamu/ · data-siswa/ · absensi/ · inventaris/
├── docs/                                   # sumber dokumentasi (lihat §16)
├── tests/
│   ├── Unit/ · Integration/ · Security/ · Feature/
│   ├── Browser/                            # Playwright (a11y + E2E ringan)
│   └── Benchmark/                          # phpbench
├── tools/                                  # skrip build, split-package, release
├── .github/workflows/                      # CI matrix
├── phpstan.neon · phpunit.xml · .php-cs-fixer.php
└── README.md · CHANGELOG.md · LICENSE · CONTRIBUTING.md · SECURITY.md
```

### 3.2 Skeleton aplikasi (`smilecore/app`, hasil `composer create-project`)

```text
myproject/
├── app/
│   ├── Console/Commands/                   # command aplikasi
│   ├── Controllers/                        # tipis
│   ├── Events/ · Listeners/
│   ├── Middleware/
│   ├── Models/
│   ├── Policies/
│   ├── Providers/                          # AppServiceProvider, EventServiceProvider
│   ├── Requests/                           # FormRequest
│   ├── Services/                           # logika bisnis
│   └── View/Components/
├── bootstrap/
│   ├── app.php                             # Application factory
│   └── cache/                              # config & route cache (writable, gitignored)
├── config/                                 # app, database, auth, session, cache, queue,
│                                           # logging, mail, storage, cors, security, bake
├── database/
│   ├── migrations/ · seeders/ · factories/ · schema/    # schema/*.php = definisi field Bake
├── routes/
│   ├── web.php · api.php · console.php
├── resources/
│   ├── views/                              # template PHP native
│   ├── lang/                               # id/ en/
│   └── frontend/                           # proyek Vite + Svelte (dev only)
├── public/
│   ├── index.php · .htaccess
│   ├── assets/                             # hasil build Vite (immutable, hashed)
│   └── uploads/                            # HANYA file publik non-sensitif
├── storage/
│   ├── app/private/                        # dokumen rahasia
│   ├── framework/{cache,sessions,views}/
│   └── logs/
├── tests/
├── smile                                   # shim: php smile ...
├── composer.json · .env.example · phpstan.neon
```

### 3.3 Layout deployment shared hosting (cPanel)

```text
/home/user/
├── smilecore-app/                # DI LUAR public_html (privat)
│   ├── app/ bootstrap/ config/ database/ resources/ storage/ vendor/
│   └── public/                   # isi folder ini yang diekspos
└── public_html/  → symlink/alias ke smilecore-app/public
    ├── index.php · assets/ · favicon.ico
```

Bila symlink tidak tersedia: salin `public/*` ke `public_html` dan set `APP_PUBLIC_PATH` + path `vendor` absolut di `index.php`. Panduan ini masuk dokumentasi deployment, bukan kode ajaib.

---

## 4. Batas Package, Namespace, dan Public API

| Package | Namespace (PSR-4) | Peran | Dependensi wajib |
|---|---|---|---|
| `smilecore/framework` | `SmileCore\` | Kernel, HTTP, DB/ORM, security, auth dasar | psr/*, phpdotenv, guzzlehttp/psr7, fast-route |
| `smilecore/cli` | `SmileCore\Cli\` | Binary `smile`, registry command | framework, symfony/console |
| `smilecore/smile` | `SmileCore\Smile\` | Generator kode | framework, cli |
| `smilecore/auth` | `SmileCore\Auth\` | Auth+RBAC installer & fitur | framework, cli (opsional) |
| `smilecore/ui-generator` | `SmileCore\UiGenerator\` | Generator panel/dashboard/CRUD UI | smile, framework |
| `smilecore/landing-studio` | `SmileCore\LandingStudio\` | Page builder, publish, static export | framework, cli (opsional) |
| `smilecore/theme-aurora` | `SmileCore\Theme\Aurora\` | Design tokens + preset + aset | framework (longgar) |
| `smilecore/app` | `App\` (aplikasi) | Skeleton | semua di atas (pilihan) |

**Aturan public API (dijaga semver):**

1. Yang publik: kelas `final`/interface di namespace terdokumentasi, config key, CLI signature, nama tabel auth, event/hook name, stub output shape.
2. Yang internal: apa pun bertanda `@internal`, namespace `SmileCore\*\Internal`, struktur array konfigurasi internal, protected method non-final.
3. Menambah parameter opsional = MINOR. Mengubah signature, menghapus method, mengubah nama tabel/kolom = MAJOR + migration guide.
4. Setiap rilis menyertakan `UPGRADING.md` dan `php smile upgrade:check` yang membandingkan versi + config usang.

---

## 5. Baseline PHP dan Ekstensi

### 5.1 Versi

| Item | Keputusan | Alasan |
|---|---|---|
| Minimum (`composer.json`) | **`php: >=8.4.1`** | Lantai sebenarnya dari dependency terkunci; 8.4 banyak tersedia di hosting (ADR-0018) |
| Versi kanonis dev/CI utama | **8.4** (juga diuji 8.5) | Baseline; PHP 8.5 tetap diuji penuh di CI |
| Matriks uji | 8.4 dan 8.5 di CI; 8.6 job eksperimental (`continue-on-error`) | 8.6 (rilis 19 Nov 2026) target *forward compatibility*, belum menjadi baseline |
| Fitur bahasa | Boleh: readonly class, typed constants, `json_validate`, enum, first-class callable, property hooks, asymmetric visibility (8.4+) | Semua tersedia di 8.4 |
| Dilarang di inti | Sintaks khusus 8.5+/8.6+ | Akan memutus baseline 8.4 |

Sumber jadwal dukungan: php.net/supported-versions.php (per 28 Nov 2026).

### 5.2 Ekstensi

| Wajib | Kegunaan | Catatan `doctor` |
|---|---|---|
| `pdo`, `pdo_mysql` | Database | Gagal → stop |
| `mbstring` | String, validasi, slug | Gagal → stop |
| `json` | Config, API | Gagal → stop |
| `openssl` | Enkripsi, signed URL, TLS | Gagal → stop |
| `fileinfo` | Verifikasi MIME upload | Gagal → stop |
| `session`, `hash`, `filter`, `ctype`, `tokenizer` | Inti | Gagal → stop |

| Opsional | Kegunaan | Jika absen |
|---|---|---|
| `intl` | Format tanggal/angka lokal | Fallback ke helper internal |
| `gd`/`imagick` | Re-encode gambar upload | Upload gambar ditolak bila tidak ada (`doctor` memberi tahu) |
| `zip` | Export/import, packaging | Fitur terkait dinonaktifkan |
| `curl` | Storage S3, notifikasi webhook | Adapter terkait nonaktif |
| `pcntl` | Graceful shutdown worker (VPS) | Worker jalan tanpa signal handling |
| `redis` (ext) atau `predis` | Cache/queue VPS | Default file/database |

`php smile doctor` melaporkan tabel di atas dengan status **OK / WARN / FAIL** dan exit code non-zero bila ada FAIL.

---

## 6. Audit Dependency dan Lisensi

Kebijakan: **inti hanya menerima dependency MIT/BSD/Apache-2.0 yang aktif dipelihara**. LGPL hanya boleh sebagai package opsional yang tidak dimodifikasi dan tidak di-link statis (karena PHP memuat saat runtime, ini tetap perlu dicatat di `NOTICE`). GPL/AGPL tidak dipakai di inti. Setiap penambahan dependency wajib lewat ADR singkat.

### 6.1 Runtime wajib — `smilecore/framework`

| Package | Versi | Lisensi | Alasan dipakai | Risiko |
|---|---|---|---|---|
| `psr/container` | ^2.0 | MIT | Kontrak DI (PSR-11) | — |
| `psr/log` | ^3.0 | MIT | Kontrak logging (PSR-3) | — |
| `psr/http-message` | ^2.0 | MIT | Kontrak Request/Response | — |
| `psr/http-factory` | ^1.1 | MIT | Factory PSR-7 | — |
| `psr/http-server-handler` + `-middleware` | ^1.x | MIT | Kontrak PSR-15 | — |
| `guzzlehttp/psr7` | ^2.7 | MIT | Implementasi PSR-7 matang; menghindari menulis ulang stream/upload parsing | Ukuran sedang (~puluhan file, tanpa ekstensi khusus) |
| `vlucas/phpdotenv` | ^5.6 | BSD-3-Clause | Parser `.env` | — |
| `nikic/fast-route` | ^1.3 | BSD-3-Clause | Dispatcher route cepat & stabil | Kita tambahkan lapisan grup/prefix/nama/middleware di atasnya |

**Total inti: 8 package.** Framework tidak memuat template engine pihak ketiga, ORM pihak ketiga, atau framework HTTP pihak ketiga.

### 6.2 Runtime opsional (package terpisah / `suggest`)

| Package | Dipakai oleh | Lisensi | Catatan |
|---|---|---|---|
| `symfony/console` ^7 | `smilecore/cli` | MIT | Hanya CLI; tidak masuk runtime web |
| `spomky-labs/otphp` | — | MIT | **Tidak dipakai.** 2FA memakai TOTP internal di atas `hash_hmac` (bukan algoritma kriptografi baru); lihat `docs/auth.md` |
| `paragonie/constant_time_encoding` | — | MIT | Tidak dipakai karena otphp tidak dipasang |
| `symfony/mailer` | adapter mail SMTP | MIT | Alternatif: `mail()` native (default shared hosting) |
| `league/flysystem` ^3 | `Storage\S3Adapter` | MIT | Hanya bila S3 dipakai |
| `predis/predis` ^2 | cache/queue Redis | MIT | Murni PHP, tidak butuh ekstensi |
| `ramsey/uuid` ^4 | UUID/ULID model | MIT | Opsional; default pakai auto-increment |
| `guzzlehttp/guzzle` ^7 | HTTP client (webhook, provider WA/FCM) | MIT | Bisa diganti `curl` wrapper internal |

### 6.3 Development / CI

| Package | Lisensi | Fungsi |
|---|---|---|
| `phpunit/phpunit` ^11 | BSD-3-Clause | Test runner utama (Pest tidak diwajibkan) |
| `phpstan/phpstan` ^2 | MIT | Static analysis level 8 (inti) |
| `friendsofphp/php-cs-fixer` ^3 | MIT | Formatting PSR-12 |
| `fakerphp/faker` ^1 | MIT | Factory/seeder |
| `phpbench/phpbench` ^1 | MIT | Benchmark reproducible |
| `infection/infection` | BSD-3-Clause | Mutation test untuk `Security/`, `Validation/`, `Authorization/` (opsional, nightly) |
| `rector/rector` | MIT | Upgrade otomatis antar versi PHP (opsional) |

### 6.4 Frontend (Aurora UI & starter)

| Package | Lisensi | Fungsi | Catatan |
|---|---|---|---|
| `svelte` ^5 | MIT | UI first-party | Wajib Svelte 5 runes |
| `vite` ^7 | MIT | Build dev | Hanya build time |
| `typescript` ^5.6 | Apache-2.0 | Tipe | — |
| `tailwindcss` ^4 | MIT | Utility CSS | Dipakai lewat token CSS variables |
| `bits-ui` | MIT | Primitif aksesibel (dialog, popover, select, dll.) | Hanya primitif; styling milik Aurora |
| `lucide-svelte` | ISC | Ikon | Import per-ikon (tree-shaken) |
| `chart.js` ^4 | MIT | Grafik | ~60 KB gzip; dimuat lazy per halaman yang butuh |
| `@internationalized/date` | MIT | Date picker lintas locale | — |
| `clsx` + `tailwind-merge` | MIT | Komposisi class | — |
| `@playwright/test` | Apache-2.0 | E2E + a11y (dev) | — |
| `@axe-core/playwright` | MPL-2.0 | Audit aksesibilitas (dev) | Dev-only; tidak didistribusikan |

### 6.5 Yang **tidak** dipakai dan alasannya

| Kandidat | Alasan ditolak |
|---|---|
| Laravel/Symfony full-stack | Bertentangan dengan tujuan framework mandiri (boleh belajar konsep, bukan source) |
| Doctrine ORM/DBAL | Terlalu berat untuk shared hosting; introspeksi cukup via `information_schema` |
| Twig/Blade | Template engine PHP native cukup; menghindari compiler tambahan & permukaan serangan |
| React/MUI | Bukan stack SmileCodes; ukuran bundle besar |
| Monolog | Logger PSR-3 sederhana cukup; channel + redactor kita tulis sendiri |
| PHPMailer (LGPL-2.1) | `symfony/mailer` (MIT) atau `mail()` lebih ringan secara lisensi |
| Framework CSS penuh (Bootstrap) | Bentrok dengan design token Aurora |

### 6.6 Lisensi produk SmileCore sendiri

Keputusan (D2): **inti (`smilecore/framework` + CLI + Bake) MIT**, tema/starter premium boleh lisensi komersial terpisah. Semua file menyertakan header SPDX, dan repo memuat `LICENSE`, `NOTICE`, serta `composer licenses --format=json` di CI.

---

## 7. Spesifikasi CLI (`php smile`)

### 7.1 Konvensi

- Binary: `vendor/bin/smile` (plus shim `./smile` di root proyek).
- Nama command: `domain:action` (`make:*`, `bake:*`, `auth:*`, `migrate:*`, `db:*`, `route:*`, `theme:*`, `landing:*`).
- **Command hanya terdaftar bila sudah diimplementasikan dan diuji.** Command masa depan disimpan di registry ber-flag `hidden` + `planned`, tidak muncul di `list` (memenuhi aturan "jangan tampilkan command palsu").
- Global flag: `--no-interaction` (`-n`), `--dry-run`, `--json`, `--env=`, `-v|-vv|-vvv`, `--quiet`, `--ansi|--no-ansi`.
- Output: data → stdout, diagnostik/error → stderr. Prompt hanya bila TTY dan bukan `--no-interaction`.
- Setiap command punya `--help` dengan contoh nyata dan exit code yang didokumentasikan.

### 7.2 Exit code

| Code | Arti |
|---|---|
| 0 | Sukses |
| 1 | Error umum / exception tak tertangani |
| 2 | Kesalahan penggunaan (argumen/opsi salah) |
| 3 | Environment/config tidak valid (`.env`, APP_KEY, config hilang) |
| 4 | Database tidak tersedia / migration gagal |
| 5 | Validasi input gagal |
| 6 | Resource tidak ditemukan |
| 7 | Konflik file (target sudah ada & berbeda, tanpa `--force`) |
| 8 | Prasyarat tidak terpenuhi (`doctor` FAIL, dependency hilang) |
| 130 | Dibatalkan pengguna (Ctrl-C) |

### 7.3 Daftar command dan phase ketersediaan

| Command | Fungsi | Phase aktif |
|---|---|---|
| `smile new <Nama>` | Buat proyek baru dari skeleton | 1 |
| `smile serve [--host --port]` | Dev server (PHP built-in, loopback) | 2 |
| `smile version` | Versi framework + PHP + app | 1 |
| `smile doctor [--json]` | Diagnostik lingkungan (lihat §5) | 1 |
| `smile route:list [--json]` | Daftar route + middleware | 2 |
| `smile make:controller <Name>` | Controller | 4 |
| `smile make:model <Name>` | Model | 4 |
| `smile make:migration <name>` | Migration | 3 |
| `smile make:service <Name>` | Service | 4 |
| `smile make:middleware <Name>` | Middleware | 4 |
| `smile make:request <Name>` | FormRequest | 4 |
| `smile make:seeder <Name>` | Seeder | 3 |
| `smile make:factory <Name>` | Factory | 3 |
| `smile migrate [--force]` | Jalankan migration | 3 |
| `smile migrate:rollback [--step]` | Rollback | 3 |
| `smile migrate:status` | Status migration | 3 |
| `smile migrate:refresh` | Reset + migrate (konfirmasi wajib di luar `local`) | 3 |
| `smile db:seed [--class]` | Seeder | 3 |
| `smile db:show` | Introspeksi tabel | 3 |
| `smile bake` | Menu interaktif | 4 |
| `smile bake <type> <Name>` | Generator (model/controller/crud/api/relation) | 4 |
| `smile bake scaffold` | Generate dari database existing | 4 |
| `smile auth:install` | Installer auth interaktif | 5 |
| `smile auth:install --ui` | + halaman auth Svelte | 5/7 |
| `smile make:role <Name>` | Role | 5 |
| `smile make:permission <name>` | Permission | 5 |
| `smile role:grant <Role> <perm>` | Grant | 5 |
| `smile cache:clear` | Bersihkan cache | 6 |
| `smile config:cache` / `config:clear` | Cache config | 6 |
| `smile queue:work [--once]` | Proses queue (cron-friendly `--once`) | 9 |
| `smile test [--filter --coverage]` | Wrapper test | 2 |
| `smile make:admin` | Admin panel | 8 |
| `smile make:dashboard` | Dashboard | 8 |
| `smile make:landing` / `make:page` | Landing / halaman | 10 |
| `smile landing:build\|preview\|export\|publish` | Pipeline landing | 10 |
| `smile theme:list\|install\|current` | Theme manager | 7+ |
| `smile upgrade:check` | Cek kompatibilitas upgrade | 12 |

### 7.4 Perilaku konsisten

- Operasi destruktif (`migrate:refresh`, `db:wipe`, `theme:remove`) → konfirmasi teks + menolak bila `APP_ENV=production` tanpa `--force`.
- Semua generator: `--dry-run` mencetak diff, tidak menulis apa pun.
- Output `--json` stabil (schema terdokumentasi) untuk dipakai CI/integrasi Studio nanti.

---

## 8. Spesifikasi SmileCore Bake

### 8.1 Kontrak generator

Setiap generator: **input terdefinisi → rencana file → validasi konflik → tulis → laporan**. Rencana (`GenerationPlan`) berisi daftar `{path, stub, variables, overwrite policy}`; ditulis atomik (`.tmp` → `rename`) dan tercatat di `bake.lock` (hash per file) agar framework tahu file mana hasil generate yang belum disentuh developer.

### 8.2 Sumber definisi field

Dua sumber, satu bentuk:

1. `database/schema/<Table>.php` — definisi manual (dipakai generator & sebagai dokumentasi model).
2. Introspeksi `information_schema` (`--from-db`) — tabel/kolom/PK/FK/index/nullable/default → dipetakan ke bentuk yang sama.

Contoh bentuk definisi:

```php
return [
    'table' => 'students',
    'model' => 'Student',
    'timestamps' => true,
    'softDeletes' => false,
    'fields' => [
        'name'        => ['type' => 'string', 'length' => 150, 'required' => true, 'index' => true],
        'nis'         => ['type' => 'string', 'length' => 20, 'unique' => true],
        'class_room_id' => ['type' => 'foreignId', 'references' => 'class_rooms.id', 'onDelete' => 'restrict'],
        'status'      => ['type' => 'enum', 'values' => ['active', 'inactive'], 'default' => 'active'],
        'birth_date'  => ['type' => 'date', 'nullable' => true],
    ],
];
```

### 8.3 Pemetaan tipe (inti introspeksi)

| MySQL | PHP cast | Validasi | Input Aurora |
|---|---|---|---|
| `varchar(n)` | `string` | `string\|max:n` | text |
| `text` | `string` | `string` | textarea |
| `int/bigint` | `int` | `integer` | number |
| `decimal(p,s)` | `string` (bcmath-safe) | `numeric` | number (step sesuai s) |
| `boolean/tinyint(1)` | `bool` | `boolean` | switch |
| `date`/`datetime`/`timestamp` | `DateTimeImmutable` | `date` | date picker |
| `enum(...)` | `string` | `in:a,b` | select |
| `json` | `array` | `array` | repeater/JSON editor |
| FK (`*_id`) | relation | `exists:table,id` | select (searchable) |

### 8.4 Mode dan file yang dihasilkan

| Mode | Output |
|---|---|
| `bake model Student` | Model + `database/schema/Students.php` + cast/relasi + factory |
| `bake controller Student` | Controller + Service + FormRequest + route entry |
| `bake crud Student` | Model, migration (bila belum ada), Service, Request, Controller, route resource, views PHP (list/detail/create/edit/delete) |
| `bake crud Student --api` | + `app/Http/Api/V1/StudentController`, API Resource, `routes/api.php`, OpenAPI stub |
| `bake crud Student --ui` | + halaman Svelte 5 (list/detail/form) memakai Aurora UI + client API typed |
| `bake crud Student --ui --api` | Full-stack (default disarankan) |
| `bake scaffold` | Pilih tabel → generate seluruh mode sekaligus |
| `bake relation Student belongsTo ClassRoom` | Method relasi di model + contoh eager load + update schema |

Semua output CRUD wajib mencakup: search, filter, sort, pagination, validasi, empty/loading/error state, dan permission hook (`can:students.view` dsb.) — bukan hanya "list dan form".

### 8.5 Proteksi modifikasi developer

1. Sebelum menulis, bandingkan hash file dengan `bake.lock`.
2. File hasil generate yang **tidak lagi cocok** → tawarkan `[s]kip / [b]ackup+diffs / [a]bort`, default abort.
3. File buatan developer yang bukan hasil generate tidak pernah ditimpa.
4. `--force` tetap membuat `.bak` bertimestamp.
5. Tidak ada merge otomatis ke file besar (`routes/web.php`): sisipkan blok bertanda `// @bake:students` agar bisa diperbarui/dihapus secara idempoten.

### 8.6 Quality gate output generator

Setiap stub yang berubah harus lulus: PHPStan (level proyek), PHP-CS-Fixer, dan test integrasi "generate → migrate → CRUD jalan" di CI. Stub yang menghasilkan kode tidak bisa dijalankan langsung menggagalkan build CI.

---
## 9. Spesifikasi SmileCore Auth & RBAC

### 9.1 Model keamanan sesi

- Autentikasi web first-party memakai **session cookie** (`HttpOnly`, `Secure` di HTTPS, `SameSite=Lax`), bukan JWT.
- Session ID diregenerasi saat login dan saat privilege berubah; session lama dihapus.
- Penyimpanan session: `files` (default shared hosting) atau `database` (opsional, memudahkan logout-all & audit).
- CSRF: token per-session (synchronizer token) disimpan di session, dibandingkan dengan `hash_equals()`; berlaku untuk semua non-GET. Untuk request JSON dipakai header `X-CSRF-TOKEN`.
- Remember-me: token `selector:validator`, validator disimpan sebagai hash; rotasi setiap pemakaian; dicabut saat logout/password change.
- API: token opaque 40+ karakter acak, disimpan sebagai SHA-256, dengan abilities; dikirim via `Authorization: Bearer`.
- 2FA: TOTP (RFC 6238) + 10 recovery code sekali pakai (di-hash).

### 9.2 Skema tabel (nama & kolom adalah public API)

| Tabel | Kolom kunci | Catatan |
|---|---|---|
| `users` | `id, name, email (unique), password, email_verified_at, two_factor_secret(encrypted), two_factor_confirmed_at, status, created_at, updated_at, deleted_at` | `status` untuk aktivasi/suspend |
| `sessions` | `id, user_id, ip, user_agent, payload, last_activity` | hanya bila driver `database` |
| `password_reset_tokens` | `email, token_hash, expires_at, used_at` | sekali pakai, kedaluwarsa 60 menit |
| `email_verification_tokens` | `user_id, token_hash, expires_at, used_at` | signed URL + token hash |
| `remember_tokens` | `user_id, selector(unique), validator_hash, expires_at` | rotasi per pemakaian |
| `api_tokens` | `id, user_id, name, token_hash, abilities(json), last_used_at, expires_at` | — |
| `login_attempts` | `email, ip, success, created_at` | dasar throttling |
| `roles` | `id, name(unique), label, is_system` | — |
| `permissions` | `id, name(unique), group` | mis. `students.create` |
| `role_permission` | `role_id, permission_id` | PK gabungan |
| `user_role` | `user_id, role_id` | multi-role |
| `audit_logs` | `id, actor_id, action, resource_type, resource_id, result, ip, meta(json), created_at` | tanpa data sensitif |

### 9.3 Alur & kebijakan

| Fitur | Kebijakan |
|---|---|
| Login | Throttle: 5 gagal / (email+IP) per 15 menit → delay progresif, lalu 429; pesan error generik (tidak bocorkan email terdaftar) |
| Password | `password_hash(PASSWORD_DEFAULT)` (argon2id bila tersedia), `password_verify`; minimum 10 karakter + cek daftar password umum lokal (tanpa API berbayar) |
| Registrasi | Opsional saat install; verifikasi email wajib bila diaktifkan; tanpa auto-login sebelum verifikasi |
| Reset password | Selalu respons sukses generik; token hash, sekali pakai, 60 menit; setelah reset → cabut semua session & remember token |
| Email verification | Signed URL + token hash; kedaluwarsa 24 jam; dapat dikirim ulang dengan throttle |
| 2FA | Enrollment wajib konfirmasi kode; recovery code ditampilkan sekali; verifikasi saat login sebelum session penuh |
| RBAC | `Gate` + `Policy` + permission name; middleware `can:`; super-admin hanya role `is_system` |
| UI permission-aware | Menu/komponen disembunyikan berdasarkan permission, **tetapi** backend tetap memeriksa setiap request (defense in depth) |

### 9.4 Permukaan instalasi

```text
php smile auth:install              # interaktif, pilih fitur
php smile auth:install --preset=minimal|standard|full
php smile auth:install --ui         # + halaman Svelte 5
php smile auth:install --no-interaction --features=login,reset,rbac
```

Ketentuan: installer mendeteksi tabel yang sudah ada, menampilkan rencana migration/route/view, dan tidak menimpa controller milik developer.

---

## 10. Spesifikasi SmileCore Aurora UI

### 10.1 Design token (kontrak CSS variables)

Prefix `--sc-`; semua komponen hanya boleh memakai token, tidak boleh hardcode warna.

| Grup | Contoh token | Nilai awal |
|---|---|---|
| Brand | `--sc-color-primary`, `--sc-color-accent`, `--sc-color-info/success/warning/danger` | Midnight Navy, Electric Blue, Violet, Cyan |
| Surface | `--sc-bg`, `--sc-surface`, `--sc-surface-raised`, `--sc-border`, `--sc-text`, `--sc-text-muted` | light & dark variant |
| Skala | `--sc-space-1..12` (basis 4px), `--sc-radius-sm/md/lg/xl`, `--sc-shadow-1..4` | — |
| Tipografi | `--sc-font-sans/mono`, `--sc-text-xs..3xl`, `--sc-leading-*` | skala 1.25 |
| Motion | `--sc-duration-fast/base/slow`, `--sc-ease` | dimatikan `prefers-reduced-motion` |

Tema = kumpulan nilai token. `[data-theme="dark"]` atau `prefers-color-scheme` mengalihkan token tanpa mengubah komponen. Kontras minimum **WCAG 2.2 AA** (4.5:1 teks, 3:1 komponen).

### 10.2 Inventaris komponen (v1)

| Kategori | Komponen |
|---|---|
| Dasar | Button, IconButton, Input, Textarea, Select, Checkbox, Radio, Switch, Badge, Avatar, Tooltip, Divider, Card, Kbd |
| Navigasi | Sidebar (collapsible), Navbar, Breadcrumb, Tabs, Pagination, Dropdown, CommandPalette, Stepper |
| Feedback | Toast, Alert, Dialog, ConfirmDialog, Drawer, Popover, Progress, Skeleton, EmptyState, ErrorState |
| Data | DataTable (search/filter/sort/pagination/column visibility/row selection/bulk action/export), StatCard, Chart (lazy), Timeline, ActivityFeed |
| Form | FormField, FormGroup, ValidationMessage, DatePicker, DateRange, FileUpload, ImageUpload, Repeater, DynamicField, MultiStepForm |
| Bisnis | UserTable, RoleEditor, PermissionMatrix, AuditLogTable, FileManager, NotificationCenter, Widgets |

Setiap komponen wajib: state `default/hover/focus-visible/active/disabled/loading/error`, keyboard, ARIA sesuai pola WAI-ARIA, dan contoh dokumentasi.

### 10.3 Application shell

Sidebar + topbar + breadcrumb + page header + content; mobile drawer; command palette (Ctrl/Cmd-K); theme switcher; user menu; notification center. **Menu didefinisikan aplikasi** (`config/navigation.php`) — framework tidak hardcode menu.

### 10.4 Anggaran & batasan

| Metrik | Target (diverifikasi di Phase 7, bukan klaim awal) |
|---|---|
| JS shell + 10 komponen inti | ≤ 75 KB gzip |
| CSS total | ≤ 45 KB gzip |
| Ikon | import per-ikon, tidak ada bundle penuh |
| Chart | lazy-load, hanya di halaman yang memakai |
| Efek glass | hanya pada 1–2 elemen permukaan, tanpa `backdrop-filter` berlapis |

Dilarang: dependency UI berbasis React, animasi yang tidak menghormati `prefers-reduced-motion`, dan font eksternal wajib.

---

## 11. Spesifikasi UI Generator

| Command | Output |
|---|---|
| `smile make:admin` | Shell lengkap: sidebar (dari config), dashboard, halaman profil, settings, notification center, theme switcher |
| `smile make:dashboard` | Halaman dashboard: stat cards, 1 chart, recent activity, quick actions — semua permission-aware & query terbatas |
| `smile bake crud X --ui` | Halaman list/detail/create/edit + delete confirm, search/filter/sort/pagination, validasi, toast |
| `smile make:page` | Halaman statis di dalam admin (layout konsisten) |

Aturan: generator tidak menyalin seluruh komponen ke proyek. Ia menghasilkan **halaman yang meng-import** `smilecore/theme-aurora`. Yang di-generate hanya kode spesifik aplikasi.

---

## 12. Spesifikasi Landing Studio

### 12.1 Model data

| Entitas | Isi |
|---|---|
| `landing_pages` | slug (unique), title, status (`draft/preview/published/archived`), template, seo (json), published_at, version |
| `landing_sections` | page_id, type, props (json), sort_order, is_visible, schema_version |
| `landing_revisions` | page_id, snapshot (json penuh: page+seksi), created_by, created_at, note |
| `landing_assets` | path, mime, size, width/height, alt, uploaded_by |
| `landing_forms` | page_id, section_id, fields(json), handler (`email/db/webhook`) |
| `landing_submissions` | form_id, payload(json), ip, created_at, consent_at |
| `landing_navigation` | menu tree per situs (multi-page) |

### 12.2 Section library (v1)

Hero, Features, Benefits, Statistics, LogoCloud, Testimonials, Pricing, Comparison, Gallery, Video, Team, Partners, FAQ, Contact, Newsletter, CTA, Footer. Tiap section: 2–3 varian layout, props divalidasi JSON Schema, renderer Svelte + fallback HTML statis.

### 12.3 Editor v1 (batasan sadar)

**Termasuk:** tambah/hapus/duplikat/urutkan/sembunyikan section, edit props, pilih varian, warna & tipografi via token, spacing preset, preview desktop/tablet/mobile, undo/redo, autosave draft, preview link bertoken.
**Tidak termasuk v1:** drag-drop bebas, custom CSS per section, animasi kustom, kolaborasi realtime. Ditunda ke Phase 14.

### 12.4 Build & publish

```text
Draft (DB) → Preview (render server, URL bertoken, noindex)
           → Build (SSG: HTML + CSS + JS hashed ke public/sites/<slug>/)
           → Publish (atomik: swap folder/symlink, simpan revision)
           → Rollback (revision sebelumnya)
```

- `landing:build` menghasilkan HTML statis murni — dapat di-host tanpa PHP/Node untuk halaman publik.
- `landing:export` menghasilkan zip (HTML + assets + sitemap.xml + robots.txt).
- `landing:publish` memindahkan build ke lokasi publik + invalidasi cache; wajib konfirmasi bila `production`.
- Form dinamis memakai endpoint SmileCore API (`POST /api/v1/landing/forms/{id}`) dengan rate limit + honeypot + token CSRF.

### 12.5 SEO

Title/description unik per halaman, canonical, Open Graph + Twitter card, sitemap otomatis, robots per-halaman, structured data (Organization/Article/Product sesuai template), alt text wajib untuk gambar konten, slug unik & redirect saat berubah.

---

## 13. Security Architecture

### 13.1 Matriks ancaman → kontrol → bukti

| # | Ancaman | Kontrol utama | Bukti uji (Phase 6) |
|---|---|---|---|
| 1 | SQL injection | Semua nilai lewat binding PDO; grammar menolak identifier tak tervalidasi; tidak ada string SQL dari input | Test injeksi pada where/order/filter/raw |
| 2 | XSS | Escape default di view (htmlspecialchars ENT_QUOTES), CSP nonce, sanitasi HTML pada konten kaya (allowlist tag) | Test payload `<script>` di form & landing section |
| 3 | CSRF | Token per session, `hash_equals`, cek origin/referer, `SameSite=Lax` | Test POST tanpa/valid token salah |
| 4 | Session fixation/hijack | Regenerasi ID, cookie HttpOnly/Secure/SameSite, idle & absolute timeout, invalidasi saat password berubah | Test login → ID berubah; session lama mati |
| 5 | Brute force | Rate limit per (email+IP), delay progresif, kode 429, audit | Test 6 percobaan gagal |
| 6 | IDOR / broken access control | Policy check per resource + query di-scope `user_id`; route `can:`; UI bukan pengaman | Test dua akun mengakses resource satu sama lain |
| 7 | Mass assignment | Model whitelist `$fillable`/schema; input tak terdaftar dibuang | Test kirim `is_admin=1` |
| 8 | Upload berbahaya | Cek size, ekstensi + MIME via `fileinfo`, re-encode gambar, nama acak, simpan di luar webroot, `Content-Disposition` saat download | Test PHP di dalam `.jpg`, SVG ber-skrip, path traversal nama file |
| 9 | Path traversal / LFI | Path resolver menolak `..`, allowlist root, template name divalidasi | Test `?view=../../etc/passwd` |
| 10 | Open redirect | Redirect hanya ke path internal atau host di allowlist | Test `?next=https://evil.tld` |
| 11 | Privilege escalation | Role/permission dicek di backend pada setiap aksi; perubahan role butuh permission khusus | Test user biasa memanggil `role:grant` endpoint |
| 12 | Kebocoran info | Stack trace hanya di `local`; request ID; JSON error konsisten; header keamanan | Test `APP_ENV=production` tidak menampilkan trace |
| 13 | Kebocoran secret | `APP_KEY` wajib; enkripsi field sensitif (2FA secret); redaksi log (`password`, `token`, `authorization`, `cookie`) | Test log tidak memuat nilai sensitif |
| 14 | Dependency rentan | `composer audit` di CI, Dependabot, review lisensi | CI job gagal bila ada advisory High/Critical |
| 15 | DoS ringan | Batas ukuran request/upload, pagination wajib, rate limit, timeout DB | Test upload > batas & query paginasi |
| 16 | Kriptografi salah | Hanya `password_hash`, `sodium`/`openssl` untuk enkripsi, `random_bytes`; tidak ada algoritma buatan sendiri | Review + test enkripsi/dekripsi roundtrip |

### 13.2 Security header default (dapat dikonfigurasi)

```text
Content-Security-Policy: default-src 'self'; script-src 'self' 'nonce-{n}'; style-src 'self' 'nonce-{n}';
  img-src 'self' data:; font-src 'self'; connect-src 'self'; frame-ancestors 'none'; base-uri 'self'
X-Content-Type-Options: nosniff
Referrer-Policy: strict-origin-when-cross-origin
Permissions-Policy: camera=(), microphone=(), geolocation=()
Strict-Transport-Security: max-age=31536000; includeSubDomains   # hanya saat HTTPS
Cross-Origin-Opener-Policy: same-origin
X-Frame-Options: DENY   # fallback browser lama
```

CSP ketat per-halaman butuh nonce; mode `report-only` disediakan untuk migrasi aplikasi lama.

### 13.3 Prinsip tambahan

- **Secure by default**: konfigurasi kosong tetap aman; `APP_DEBUG` default `false` di luar `local`.
- **Fail closed**: jika `APP_KEY` kosong atau storage tidak writable, aplikasi menolak boot dengan pesan jelas.
- **Audit trail** untuk aksi sensitif (login, role change, delete, publish, migration).
- **Tidak ada dependensi ke layanan berbayar** untuk fitur keamanan (tanpa reCAPTCHA wajib, tanpa API AI).

---

## 14. Testing Strategy

### 14.1 Piramida

| Lapis | Alat | Cakupan | Gate CI |
|---|---|---|---|
| Unit | PHPUnit | Kernel, Container, Router, Validator, QueryBuilder, ORM, Cache, Str, Gate | Wajib, cepat (<60 s) |
| Integration | PHPUnit + DB nyata (MariaDB container) | ORM+relasi, migration, session, auth flow, upload, cache, queue | Wajib |
| Feature/HTTP | PHPUnit (in-process) | CRUD, API, redirect, CSRF, permission | Wajib |
| Security | PHPUnit khusus `tests/Security` | 12 skenario §13.1 | **100% lulus, tidak boleh di-skip** |
| Generator | PHPUnit + filesystem temp | Generate → lint → migrate → jalankan CRUD | Wajib per perubahan stub |
| Browser/E2E | Playwright | Login, CRUD UI, command palette, responsive, a11y (axe) | Nightly + sebelum rilis |
| Benchmark | phpbench | Bootstrap, query, pagination, render | Nightly; angka dilaporkan, bukan diklaim |

### 14.2 Target kualitas

| Metrik | Target |
|---|---|
| Coverage baris `framework` | ≥ 80%; `Security/`, `Auth/`, `Authorization/` ≥ 95% |
| PHPStan | Level 8 untuk `packages/*/src` |
| Format | PHP-CS-Fixer PSR-12, CI gagal bila beda |
| Mutation score (security libs) | ≥ 70% (opsional, nightly) |
| Test flaky | 0 toleransi; test flaky di-quarantine dan diperbaiki |

### 14.3 Matriks CI

```text
PHP       : 8.4.1+ (CI 8.4 & 8.5; 8.6 job eksperimental, continue-on-error)
Database  : MariaDB 10.11, MariaDB 11.4, MySQL 8.0
OS        : ubuntu-latest (PHP), windows-latest (hanya smoke test CLI/filesystem)
Frontend  : Node 22 LTS (build saja) + Playwright
Tambahan  : composer audit, license check, phpstan, cs-fixer, docs build
```

### 14.4 Test yang tidak boleh dihapus/di-skip

Daftar §13.1 no. 1–12 adalah **acceptance gate** PHASE 5–6. CI menolak `markTestSkipped` pada file `tests/Security/*`.

---

## 15. Deployment Strategy

### 15.1 Shared hosting (target utama)

| Aspek | Ketentuan |
|---|---|
| PHP | ≥ 8.4.1 via PHP-FPM/CGI, ekstensi §5.2 |
| Document root | `public/` (symlink ideal; fallback salin + `APP_PUBLIC_PATH`) |
| Writable | `storage/`, `bootstrap/cache/`, `public/uploads/` |
| Cron | `* * * * * php /path/smile queue:work --once --stop-when-empty` (tidak ada scheduler bawaan; cron dijalankan server) |
| Web server | `.htaccess` (Apache), `nginx.conf.example` disediakan |
| Build aset | Dilakukan lokal/CI, hasil `public/assets` ikut deploy — **tanpa Node di server** |
| Deploy | Upload/rsync + `composer install --no-dev -o` + `smile migrate --force` + `smile doctor` |

### 15.2 VPS

PHP-FPM + Nginx, MariaDB, opsional Redis (cache/queue), worker `queue:work` via systemd/supervisor, `queue:work --once` via cron, OPcache + `config:cache` (tidak ada route cache atau scheduler bawaan), logrotate, backup DB harian dengan `smile db:backup`.

### 15.3 Prosedur rilis framework

1. `CHANGELOG.md` + `UPGRADING.md` diperbarui.
2. CI lengkap hijau + benchmark tercatat.
3. Tag `vX.Y.Z`, build artefak theme, publish package.
4. `smile upgrade:check` di aplikasi contoh (SuperSMA-like) lulus.
5. Rollback plan: aplikasi dapat pin versi sebelumnya karena tidak ada perubahan destruktif pada tabel inti tanpa migration opsional.

### 15.4 Backup & restore

`smile db:backup` (wrapper `mysqldump`, aman untuk shared hosting) + panduan backup storage; alur dump → drop → restore diuji otomatis di `tests/Integration/DbBackupCommandTest.php`.

---

## 16. Educational Documentation Plan

Dua jalur dokumentasi dari satu sumber Markdown (`docs/`), dibangun statis:

| Jalur | Audiens | Ciri |
|---|---|---|
| Developer Docs | Programmer | Referensi API, arsitektur, extension, security, testing, deployment, upgrading |
| Student Docs | Siswa SMK/SMA | Bahasa sederhana, diagram, langkah bertahap, latihan, kuis, mini project, penjelasan kode per bagian |

Struktur folder mengikuti §65 prompt induk (`introduction/`, `installation/`, `routing/`, …, `tutorials/`). Setiap halaman contoh kode harus berasal dari `examples/*` yang benar-benar dijalankan CI (dokumentasi tidak boleh memuat kode fiktif).

**Rencana 10 proyek siswa** (urut kesulitan): Buku Tamu → Data Siswa → Absensi → Inventaris → Kas Kelas → Perpustakaan → Pendaftaran → Penjualan → Dashboard Administrasi → Company Profile.

Setiap tutorial memuat: tujuan, prasyarat, langkah, kode lengkap, penjelasan keamanan (validasi/otorisasi), latihan, dan tantangan.

---

## 17. Roadmap Eksekusi dan Gate

Fase mengikuti prompt induk; kolom "bukti" adalah syarat masuk fase berikutnya.

| Phase | Fokus | Bukti lulus (gate) |
|---|---|---|
| **0** | Blueprint & keputusan | Dokumen ini disetujui; ADR ditulis; keputusan D1–D10 terjawab |
| 1 | Kernel, config, env, container, CLI dasar, error handling | `smile new` → `smile doctor` hijau; unit test kernel; app "hello" jalan |
| 2 | HTTP engine, routing, middleware, session, view | `route:list`, CRUD baca-tulis via view; test HTTP + session + CSRF |
| 3 | DB engine: PDO, query builder, ORM, migration, seeder, relasi | CRUD MariaDB jalan; test relasi & N+1 detector |
| 4 | Bake (model/controller/crud/api/ui/relation/introspection) | Generate → migrate → CRUD jalan di CI; konflik file terlindungi |
| 5 | Auth + RBAC | Semua skenario login/reset/2FA/RBAC lulus; security test 100% |
| 6 | Security & performance pass | Matriks §13.1 lulus; benchmark tercatat; hardening header aktif |
| 7 | Aurora UI | Design token + shell + komponen inti; audit a11y; budget bundle terukur |
| 8 | UI Generator | `make:admin` + `make:dashboard` menghasilkan panel yang jalan |
| 9 | API & integrasi | OpenAPI, versioning, queue/event/notification adapter; test dua klien |
| 10 | Landing Studio | Generate → edit → build statis → publish → rollback |
| 11 | Educational mode | Docs developer + siswa; 10 tutorial tervalidasi |
| 12 | Release candidate `1.0.0-rc` (bukan `1.0.0`) | Uji shared hosting nyata + VPS; security & performance report; **gate ADR-0016 lulus sebelum `1.0.0` final** |
| 13 | Integrasi SuperSMA | SuperSMA jalan di atas SmileCore tanpa patch inti |
| 14 | Studio & marketplace | Ditunda sampai fondasi stabil |

**Aturan gate:** tidak ada fase yang diumumkan selesai tanpa bukti di kolom ketiga. Fitur setengah jadi disembunyikan dari CLI/dokumentasi dan dicatat di `CHANGELOG` bagian "Belum tersedia".

---

## 18. Keputusan yang Membutuhkan Persetujuan Anda

Kolom **Rekomendasi** adalah default yang akan saya pakai bila Anda tidak menentukan lain. Keputusan bertanda ★ memblokir PHASE 1.

**Status: seluruh D1–D20 DISETUJUI pemilik produk pada 28 November 2026.** Rincian tercatat di [`docs/architecture/decisions.md`](decisions.md) dan ADR di `docs/architecture/adr/`.

| # | Keputusan | Rekomendasi | Alternatif |
|---|---|---|---|
| D1 ★ | Versi PHP minimum | **8.4.1** (uji 8.4–8.6) | 8.3 (dependency menuntut ≥8.4.1) atau 8.5/8.6 (terlalu sempit untuk hosting) |
| D2 ★ | Lisensi SmileCore | **Inti MIT; tema/premium komersial** | MIT semua; proprietary penuh |
| D3 ★ | Struktur repo | **Monorepo `packages/*` siap split** | Multi-repo sekarang (overhead rilis) |
| D4 ★ | Frontend first-party | **Svelte 5 hanya; adapter lain via API** | Tambah adapter Vue/React di v1 (beban besar) |
| D5 ★ | Template engine | **PHP native + helper aman** | Compiler mirip Blade/Twig (kompleks, permukaan serangan) |
| D6 ★ | Router | **FastRoute sebagai matcher + lapisan SmileCore** | Router buatan sendiri (risiko & waktu) |
| D7 ★ | CLI runtime | **symfony/console** | CLI buatan sendiri |
| D8 ★ | Identitas teknis | **Vendor `smilecore/`, namespace `SmileCore\`, binary `smile`** | Nama lain (mohon sebutkan) |
| D9 ★ | Cakupan Landing Studio v1 | **Section-based editor (tanpa drag bebas)** | Editor visual penuh sejak v1 (risiko jadwal) |
| D10 ★ | Model auth web | **Session cookie + API token opaque; TOTP opsional** | JWT untuk semua (tidak disarankan) |
| D11 | Dukungan database | **MariaDB 10.6+/MySQL 8.0+ saja di v1** | Tambah PostgreSQL (beban grammar & test) |
| D12 | Multi-tenancy | **Tidak di inti; jadi starter kit nanti** | Masuk inti v1 |
| D13 | i18n | **Middleware + file `lang/` di v1; UI switcher menyusul** | Tunda seluruhnya |
| D14 | Distribusi Aurora UI | **Package Composer berisi aset prebuilt + lib npm untuk dev** | npm-only (server butuh Node) atau copy-paste komponen |
| D15 | Situs dokumentasi | **Markdown + generator statis (VitePress, dev-only)** | Pakai Landing Studio sendiri (nanti) |
| D16 | Browser target | **2 versi terakhir Chrome/Edge/Firefox/Safari; iOS Safari 16+** | Dukungan lebih luas (biaya CSS) |
| D17 | Test framework | **PHPUnit saja** | Pest juga (dukungan ganda) |
| D18 | Penomoran versi | **0.x sampai gate ADR-0016 lulus; 1.0.0 hanya setelah gate; Phase 12 maksimal 1.0.0-rc** | 1.0 lebih awal (sulit menjaga janji semver) |
| D19 | Bahasa dokumentasi | **Indonesia (utama) + Inggris (ringkas) untuk referensi API** | Indonesia saja; Inggris saja |
| D20 | Cakupan contoh aplikasi awal | **Buku Tamu + Data Siswa sebagai `examples/`** | Lebih banyak contoh lebih awal |

Catatan: D11–D20 tidak memblokir PHASE 1, tetapi D11 dan D14 sebaiknya diputuskan sebelum PHASE 3 dan PHASE 7.

---

## 19. Risiko dan Trade-off yang Diakui

| Risiko | Dampak | Mitigasi |
|---|---|---|
| Shared hosting tanpa SSH/Composer | Deploy sulit | Sediakan mode "upload `vendor/` + `smile doctor`"; dokumentasi cPanel langkah demi langkah |
| Batas memori 64–128 MB | ORM/import besar gagal | Pagination wajib, streaming export, batas upload, benchmark di lingkungan 128 MB |
| Generator = beban pemeliharaan | Stub usang | Stub diuji CI (generate→run); versi stub dicatat di `bake.lock` |
| Cakupan ekosistem sangat luas | Tidak ada yang selesai | Gate per fase, MVP per package, fitur ditunda eksplisit |
| Svelte 5 + Laragon/XAMPP dev | Developer baru bingung | Default server-rendered; frontend build opsional dan terdokumentasi |
| Keamanan auth buatan sendiri | Celah | Tidak menulis kripto; security test wajib; review checklist OWASP |
| Kompatibilitas PHP 8.4 vs 8.5/8.6 | Fitur 8.4 boleh dipakai | CI matrix; larangan sintaks >8.4 di inti |
| Ekspektasi "seperti Laravel/Filament" | Kekecewaan | Dokumentasi batasan v1 yang jujur; rilis bertahap |

Trade-off utama yang dipilih sadar: **lebih sedikit fitur di v1, tetapi semua yang dirilis benar-benar jalan, teruji, dan aman.**

---

## 20. Definition of Done untuk PHASE 0

1. Dokumen blueprint ini disetujui (atau direvisi).
2. Keputusan D1–D10 terjawab; D11–D20 dijadwalkan.
3. ADR dibuat untuk minimal: PHP baseline, monorepo, router, CLI, template engine, session-based auth, distribusi Aurora UI.
4. Struktur folder monorepo + `composer.json` tiap package (metadata saja, tanpa implementasi) siap.
5. `docs/architecture/` berisi versi Markdown dokumen ini untuk repo.
6. Belum ada kode fitur. PHASE 1 dimulai hanya setelah poin 1–2 selesai.

---

## 21. Langkah Berikutnya

1. Menulis ADR + menaruh blueprint ini ke `docs/architecture/` di repo.
2. Membuat kerangka monorepo (folder + `composer.json` tiap package, tanpa kode fitur).
3. Memulai **PHASE 1**: Composer package, autoloading, Container, Config/Env, Kernel, error handling, CLI dasar (`smile version`, `smile doctor`), plus test-nya.
