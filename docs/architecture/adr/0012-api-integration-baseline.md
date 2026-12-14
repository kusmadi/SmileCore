# ADR-0012 — Baseline API & integrasi PHASE 9

- **Status:** Diterima
- **Tanggal:** 30 November 2026
- **Konteks:** PHASE 9 (blueprint §33–§36, §40): REST API berversi, OpenAPI, integrasi Svelte,
  event, queue, dan notifikasi.

## Konteks

Sampai PHASE 8, aplikasi hanya punya route web dan API hasil `bake crud --api` yang ditulis
per resource. Belum ada kontrak error yang seragam, mekanisme versi, dokumen OpenAPI yang
mengikuti route nyata, event, antrean durable, atau notifikasi. Semua harus tetap berjalan
di shared hosting: tanpa daemon, tanpa Redis wajib, dan tanpa Node di server produksi.

## Keputusan

1. **Versi API dari konfigurasi.** `config/api.php` memetakan versi (`v1`, `v2`, …) ke file
   route. `ApiServiceProvider` mendaftarkan grup `/api/<versi>` dengan middleware
   `ApiVersion` + `api.middleware`. File route tidak menulis prefix sendiri; controller yang
   sama dapat dipakai beberapa versi. Respons membawa `X-API-Version`, dan versi
   `deprecated` mengirim `Deprecation`/`Sunset`.
2. **Satu envelope JSON.** Sukses `{"data": ...}` (+ `meta`), gagal
   `{"error": {"code", "message", "details", "request_id"}}`. `ExceptionRenderer` memakai
   envelope ini untuk seluruh path `/api/*`, termasuk 404/405/413/429/500; path non-API tetap
   memakai halaman HTML atau JSON lama (`error.status`). `ValidationException` menjadi 422
   dengan `details` per field tanpa membocorkan pesan internal.
3. **Query daftar memakai allowlist.** `ListQuery` menangani `page`, `per_page`, `sort`,
   `filter[...]`, dan `q`; kolom di luar `sortable`/`filterable`/`searchable` adalah 400,
   bukan diabaikan. Pencarian memakai grup `whereAny` sehingga `OR`-nya tidak membatalkan
   filter `AND`. `QueryBuilder`/`Grammar` mendapat tipe where `nested` untuk ini.
4. **OpenAPI dari route, bukan anotasi.** `OpenApiGenerator` membaca `Router` untuk satu
   versi: path, method, parameter path (integer bila constraint `\d+`), operationId dari nama
   route, tag resource, respons standar, dan schema `Error`. `api.openapi.operations`
   menimpa/memperkaya satu operasi; `api.openapi.schemas` menambah schema (mis. hasil bake).
   CLI `api:docs` mencetak ke stdout atau menulis file, dengan `--check` untuk CI.
5. **Event sinkron dengan daftar eksplisit.** `EventDispatcher` menjalankan listener sesuai
   urutan daftar lalu wildcard `*`; listener dapat berupa callable, kelas invokable,
   `Kelas@method`, atau `[Kelas, 'method']`, diselesaikan container. Kedalaman dispatch
   dibatasi 32. Tidak ada auto-discovery: `config/event.php` adalah sumber kebenaran.
6. **Queue berdriver, cron-friendly.** `QueueDriver` punya implementasi `sync` (default),
   `array` (test), dan `database`. Driver database memakai `SELECT ... FOR UPDATE SKIP LOCKED`,
   kolom `attempts`/`max_attempts`/`retry_after`/`available_at`, tabel `failed_jobs`, dan
   pemulihan reservasi basi. `queue:work` selalu berhenti sendiri (batas `--max-jobs`),
   mengembalikan exit `1` bila ada job gagal, dan tidak membutuhkan worker persisten.
7. **Notifikasi lewat registry channel.** `Notification` hanya mendeskripsikan konten
   (`via`, `toArray`, `toMail`, `toWebhook`). Channel bawaan: `mail` (Mailer boundary;
   transport `log`/`mail`/`array`), `database` (tabel `notifications`, ter-scope per
   notifiable), `webhook` (POST JSON + HMAC-SHA256). Channel vendor (FCM/WhatsApp/Slack)
   didaftarkan sebagai kelas `NotificationChannel` di `config/notification.php`, diselesaikan
   container tanpa mengubah core.
8. **Klien Svelte di paket Aurora.** `createApiClient` (`@smilecore/aurora`) adalah client
   `fetch` tipis: envelope error, timeout, query builder, dan CSRF same-origin. Tidak ada
   paket npm baru dan tidak ada runtime tambahan di server.

## Konsekuensi

**Positif**

- Kontrak API (envelope, versi, paginasi, error) konsisten untuk semua resource dan dapat
  dipakai frontend terpisah, termasuk lewat token Bearer opaque tanpa cookie sesi.
- OpenAPI tidak bisa basi diam-diam; `api:docs --check` gagal bila route berubah.
- Antrean dan notifikasi berjalan pada MySQL yang sudah ada, tanpa daemon/Redis.
- Integrasi vendor tetap mungkin lewat interface, tanpa dependency di core.

**Negatif / batasan**

- CSRF tetap aktif untuk request ber-cookie; request dengan Bearer token melewati CSRF
  karena browser tidak mengirim header tersebut secara otomatis.
- Validator otomatis belum ada; `ValidationException` hanya membawa error yang disusun
  aplikasi.
- Queue hanya MySQL (belum ada Redis), belum ada scheduler daemon, dan webhook belum
  retry otomatis (bungkus dalam job).
- Email bawaan hanya `log`, `mail()`, dan `array`; SMTP/API provider adalah adapter aplikasi.
- OpenAPI tidak menebak schema database; schema resource harus disediakan aplikasi.
- Panel admin PHASE 8 tetap SPA tanpa SSR.

## Alternatif yang ditolak

- **Menulis spec OpenAPI manual per resource** — cepat basi dan tidak terhubung ke router.
- **Mematikan CSRF global untuk `/api/*`** — membuka CSRF pada endpoint ber-cookie;
  pengecualian hanya diterima untuk request Bearer token yang eksplisit.
- **Queue Redis sebagai default** — melanggar shared-hosting-first dan menambah layanan
  wajib.
- **Auto-discovery listener** — memindai seluruh direktori saat boot; mahal dan sulit
  diaudit dibanding daftar eksplisit.
- **Mengunci notifikasi ke satu vendor email** — melanggar blueprint §36.
