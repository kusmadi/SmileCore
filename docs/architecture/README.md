# Dokumentasi Arsitektur

| Dokumen | Isi |
|---|---|
| [`blueprint.md`](blueprint.md) | Blueprint PHASE 0 lengkap (disetujui 28 Nov 2026): arsitektur, struktur direktori, dependency, spesifikasi CLI/Bake/Auth/Aurora/Landing Studio, security, testing, deployment. |
| [`decisions.md`](decisions.md) | Daftar keputusan D1–D23 beserta nilai yang disetujui dan ADR terkait. |
| [`adr/`](adr/) | Architecture Decision Records. |

## ADR

| ADR | Keputusan |
|---|---|
| [0001](adr/0001-php-baseline-8.3.md) | Baseline PHP 8.3 — digantikan ADR-0017/ADR-0018 |
| [0017](adr/0017-php-baseline-8.5.md) | Baseline PHP 8.5 — digantikan [0018](adr/0018-php-baseline-8.4.md) |
| [0018](adr/0018-php-baseline-8.4.md) | Baseline PHP 8.4.1 (diuji 8.4–8.6) |
| [0002](adr/0002-monorepo-packages.md) | Monorepo `packages/*` yang siap di-split |
| [0003](adr/0003-router-fastroute.md) | FastRoute sebagai matcher + lapisan `SmileCore\Routing` |
| [0004](adr/0004-cli-symfony-console.md) | `symfony/console` untuk CLI, hanya di `smilecore/cli` |
| [0005](adr/0005-template-engine-php-native.md) | Template engine PHP native dengan helper aman |
| [0006](adr/0006-session-auth.md) | Auth web session cookie + API token opaque |
| [0007](adr/0007-aurora-distribution.md) | Aurora UI: aset prebuilt di Composer + lib npm untuk dev |
| [0008](adr/0008-svelte5-first-party.md) | Svelte 5 sebagai frontend first-party, bukan kewajiban runtime |
| [0009](adr/0009-security-performance-baseline.md) | Baseline keamanan & performa PHASE 6: CSP nonce, CORS deny-by-default, throttle via cache, upload, audit, cache, benchmark |
| [0010](adr/0010-aurora-frontend-baseline.md) | Baseline Aurora UI PHASE 7: token tunggal, chart SVG & ikon inline tanpa dependency, CSS pra-build tanpa preflight, publisher aset terverifikasi |
| [0011](adr/0011-admin-ui-generator.md) | Admin UI generator PHASE 8: SPA hash di `/admin`, API admin terpisah dengan CSRF, berkas per resource digabung Vite |
| [0012](adr/0012-api-integration-baseline.md) | Baseline API & integrasi PHASE 9: versi dari config, envelope JSON, OpenAPI dari route, event sinkron, queue database cron-friendly, notifikasi multi-channel |
| [0013](adr/0013-landing-studio-section-editor.md) | Landing Studio section-based: output statis, tanpa drag bebas |
| [0014](adr/0014-educational-mode.md) | Educational Mode: kurikulum Markdown, contoh teruji, situs VitePress dev-only |
| [0015](adr/0015-framework-not-application.md) | Batas produk: advanced web framework, bukan aplikasi web |
| [0016](adr/0016-framework-first.md) | Framework-first: contoh web dan kurikulum ditunda sampai gate framework lulus |

## Konvensi ADR

- Satu keputusan per file, bernomor urut, tidak pernah dihapus.
- Perubahan keputusan = ADR baru dengan status "Menggantikan ADR-XXXX".
- Setiap ADR memuat konteks, keputusan, konsekuensi (positif dan negatif), serta alternatif yang ditolak.
