# Architecture Decision Records

Satu keputusan per ADR, bernomor urut, tidak pernah dihapus. Perubahan keputusan dibuat
sebagai ADR baru berstatus “Menggantikan ADR-XXXX”.

| ADR | Keputusan |
|---|---|
| [0001](0001-php-baseline-8.3.md) | Baseline PHP 8.3 — digantikan ADR-0017/ADR-0018 |
| [0017](0017-php-baseline-8.5.md) | Baseline PHP 8.5 — digantikan [0018](0018-php-baseline-8.4.md) |
| [0018](0018-php-baseline-8.4.md) | Baseline PHP 8.4.1 (diuji 8.4–8.6) |
| [0002](0002-monorepo-packages.md) | Monorepo `packages/*` yang siap di-split |
| [0003](0003-router-fastroute.md) | FastRoute sebagai matcher + lapisan `SmileCore\Routing` |
| [0004](0004-cli-symfony-console.md) | `symfony/console` hanya untuk package CLI |
| [0005](0005-template-engine-php-native.md) | Template engine PHP native dengan helper aman |
| [0006](0006-session-auth.md) | Auth web session cookie + API token opaque |
| [0007](0007-aurora-distribution.md) | Distribusi Aurora UI |
| [0008](0008-svelte5-first-party.md) | Svelte 5 sebagai frontend first-party |
| [0009](0009-security-performance-baseline.md) | Baseline keamanan & performa |
| [0010](0010-aurora-frontend-baseline.md) | Baseline frontend Aurora |
| [0011](0011-admin-ui-generator.md) | Admin UI generator |
| [0012](0012-api-integration-baseline.md) | Baseline API & integrasi |
| [0013](0013-landing-studio-section-editor.md) | Landing Studio section-based |
| [0014](0014-educational-mode.md) | Educational Mode dan penundaan situs VitePress |
| [0015](0015-framework-not-application.md) | Batas produk: framework, bukan aplikasi web |
| [0016](0016-framework-first.md) | Framework-first: contoh web dan kurikulum ditunda sampai gate lulus |

Lihat juga: [keputusan arsitektur](../decisions.md), [blueprint](../blueprint.md),
[rencana situs dokumentasi](../plans/vitepress-docs-site.md).
