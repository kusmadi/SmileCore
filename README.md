# SmileCore

[![CI](https://github.com/kusmadi/SmileCore/actions/workflows/ci.yml/badge.svg)](https://github.com/kusmadi/SmileCore/actions/workflows/ci.yml)
[![Docs](https://github.com/kusmadi/SmileCore/actions/workflows/docs.yml/badge.svg)](https://github.com/kusmadi/SmileCore/actions/workflows/docs.yml)
[![PHP](https://img.shields.io/badge/PHP-%E2%89%A58.4.1-777bb4.svg)](https://www.php.net/)
[![License: MIT](https://img.shields.io/badge/License-MIT-green.svg)](LICENSE)

**A modern, secure-by-default PHP framework for building complete web applications —
without giving up shared hosting.**

SmileCore gives you a clean PHP 8.4+ foundation, a powerful code generator, production-grade
authentication and security, a REST API layer with OpenAPI, a first-party Svelte 5 design
system, an admin panel generator, and a static landing page builder. Everything runs on
standard PHP and MySQL/MariaDB, with no mandatory daemon, Redis server, or Node.js runtime
in production.

Built by [SmileCodes Teknologi Indonesia](https://github.com/kusmadi/SmileCore). Current
version: **1.0.0-rc3**.

## Why SmileCore

- **Secure by default.** CSRF protection, output escaping, CSP with per-request nonces,
  prepared statements, hashed passwords, rate limiting, secure file uploads, session
  revocation per device, and audit logging are part of the framework, not add-ons.
- **Ship faster.** Generate models, migrations, services, CRUD pages, REST endpoints, OpenAPI
  stubs, and admin panels from one schema definition with `php smile bake`.
- **Built for real hosting.** Runs on shared hosting with PHP and MySQL/MariaDB. Queue jobs
  work through cron, cache works on the filesystem, and frontend assets are prebuilt static
  files.
- **A complete toolkit.** Authentication and RBAC, 2FA, OAuth login, REST API, events,
  queues, scheduler, notifications, storage, cache, and a landing page builder share one
  consistent API.
- **Modern frontend included.** Aurora UI provides Svelte 5 components, a full application
  shell, dark/light themes, and a generated admin panel — all self-hosted and lightweight.
- **Tested and documented.** Unit, integration, security, and browser E2E tests run in CI
  across PHP 8.4/8.5 and MySQL 8.0/MariaDB 10.6. Deployment on real shared hosting is
  verified.

## Quick start

Requirements: PHP **8.4.1+** with `mbstring`, `pdo_mysql`, `fileinfo`, `intl`, `curl`,
`dom`, `xml`, and `tokenizer`; MySQL **8.0+** or MariaDB **10.6+**; Composer 2.

```bash
git clone https://github.com/kusmadi/SmileCore.git
cd SmileCore
composer install

php packages/cli/bin/smile new demo-app --path=/tmp
cd /tmp/demo-app
php smile doctor
php smile serve
```

Open `http://127.0.0.1:8000`. Packagist publication is in preparation; until the packages are
live, install from the repository as shown above. The release procedure is documented in
[`docs/release.md`](docs/release.md).

## What you can build

- **Business web apps and admin panels** — CRUD, filters, search, pagination, forms, charts,
  and permission-aware navigation generated from a schema.
- **REST APIs** — versioned routes, uniform JSON envelopes, token authentication with
  abilities, allowlisted filtering and sorting, rate limiting, and OpenAPI 3.1 output.
- **SaaS dashboards and internal tools** — Svelte 5 admin UI, notifications, queues, and
  scheduler.
- **Marketing sites and landing pages** — section-based Landing Studio with local editor,
  SEO, static export, publishing, version history, and rollback.

## Explore the ecosystem

| Package | What it gives you |
|---|---|
| `smilecore/framework` | Kernel, container, config, HTTP, routing, PSR-15 middleware, sessions, views, database, ORM, migrations, validation, cache, storage, audit, events, queue, scheduler, notifications |
| `smilecore/auth` | Login, password reset, email verification, remember-me, 2FA (TOTP), session management, RBAC, API tokens, OAuth |
| `smilecore/smile` | Code generator: models, migrations, services, CRUD, REST API, relations, database introspection |
| `smilecore/ui-generator` | Svelte 5 admin panel and dashboard generator with CRUD screens and permission-aware menus |
| `smilecore/theme-aurora` | Aurora UI design system: tokens, 39 Svelte 5 components, application shell, API client |
| `smilecore/landing-studio` | Section library, SEO, preview editor, static build, publishing, and version history |
| `smilecore/cli` | The `smile` command-line tool: generators, migrations, diagnostics, and operations |

## Features

### Authentication and security

- Session authentication with cookie hardening, session ID regeneration, and automatic
  invalidation when a password changes.
- RBAC with roles, permissions, and a system super-admin role.
- Optional email verification, password reset, remember-me tokens, per-device session
  management, and login history.
- TOTP two-factor authentication with single-use recovery codes, encrypted secrets, and
  per-user/IP attempt limits that survive new logins.
- OAuth login for Google and GitHub with verified-email linking rules.
- Security headers, CSP nonces, CORS, CSRF, request size limits, trusted proxy support,
  secure uploads, encrypted/hashed secrets, and redacted audit logs.

See [`docs/security.md`](docs/security.md) and [`docs/auth.md`](docs/auth.md).

### Developer experience

Start from a schema and generate the pieces you need. Generated files never overwrite your
work; conflicts fail with a clear exit code and `--force` keeps a `.bak` backup.

```bash
php smile bake crud Student --ui --api
php smile auth:install
php smile make:admin --title="School Admin"
php smile migrate
```

`php smile doctor` checks your environment. `php smile route:list`, `db:backup`,
`mail:test`, and `proxy:cloudflare --write` cover day-to-day operations.

### REST API and OpenAPI

Every API version lives under `/api/<version>` with a consistent success/error envelope,
request IDs, validation errors, pagination metadata, and token abilities.

```bash
php smile api:docs --output=docs/openapi.json
php smile api:token budi@example.test --abilities=students.read
```

See [`docs/api.md`](docs/api.md) for routes, authentication, and response formats.

### Frontend and admin UI

Aurora UI ships prebuilt CSS/JS for server-rendered PHP pages and Svelte 5 components for
interactive apps. The admin generator produces a complete Svelte 5 panel at `/admin` with a
dashboard, profile, settings, notifications, and CRUD pages per resource.

See [`docs/frontend.md`](docs/frontend.md) and [`docs/ui-generator.md`](docs/ui-generator.md).

### Landing Studio

Create static marketing sites from reusable sections, edit them locally, and publish plain
HTML/CSS with version history and rollback — no Node.js or database needed on the target
server.

```bash
php smile make:landing "My Site" --template=saas
php smile landing:build
php smile landing:publish --output=public/site --message="First release"
```

See [`docs/landing-studio.md`](docs/landing-studio.md).

### Operations for shared hosting

- **Queue:** `sync`, `array`, and `database` drivers (uses `SKIP LOCKED`), with failed jobs
  and retries.
- **Scheduler:** `php smile schedule:run` from cron with due tasks, timeouts, and dry runs.
- **Notifications:** mail, database, webhook with HMAC signing and SSRF guard, FCM, and
  WhatsApp Cloud API.
- **Cache and storage:** file, array, database, and Redis cache; local, public, private, and
  S3-compatible disks.
- **Diagnostics:** structured error logs with request IDs and client IPs, opt-in access log,
  and `php smile doctor`.

See [`docs/deployment.md`](docs/deployment.md) and [`docs/integration.md`](docs/integration.md).

## Documentation

| Document | Contents |
|---|---|
| [`docs/README.md`](docs/README.md) | Documentation index |
| [`docs/cli.md`](docs/cli.md) | Every command and option |
| [`docs/bake.md`](docs/bake.md) | Code generator and schema reference |
| [`docs/auth.md`](docs/auth.md) | Authentication, 2FA, OAuth, RBAC, API tokens |
| [`docs/security.md`](docs/security.md) | Security model, headers, rate limits, caching, audit |
| [`docs/api.md`](docs/api.md) | REST API, OpenAPI, error formats |
| [`docs/frontend.md`](docs/frontend.md) | Aurora UI and Svelte integration |
| [`docs/ui-generator.md`](docs/ui-generator.md) | Admin panel generator |
| [`docs/landing-studio.md`](docs/landing-studio.md) | Landing pages and publishing |
| [`docs/integration.md`](docs/integration.md) | Events, queues, scheduler, notifications |
| [`docs/deployment.md`](docs/deployment.md) | Shared hosting deployment guide |
| [`docs/testing.md`](docs/testing.md) | Running and writing tests |
| [`docs/release.md`](docs/release.md) | Package build and release procedure |
| [`CHANGELOG.md`](CHANGELOG.md) | Release notes |
| [`UPGRADING.md`](UPGRADING.md) | Upgrade guide |

## Quality and compatibility

- **PHP:** 8.4 and 8.5 tested in CI, plus an experimental PHP 8.6 job for forward
  compatibility. Minimum version: 8.4.1.
- **Databases:** MySQL 8.0 and MariaDB 10.6 tested in CI.
- **Checks:** PHPUnit, PHPStan level 8, PHP-CS-Fixer, OpenAPI sync check, documentation link
  check, and Playwright browser E2E.
- **Real-world verification:** deployed and tested on shared hosting with LiteSpeed,
  HTTPS/HSTS, secure cookies, migrations, and REST endpoints.

See [`docs/testing.md`](docs/testing.md) for test environment variables and commands.

## Project status

SmileCore is at **1.0.0-rc3**. The core API, security model, generators, UI, and deployment
path are implemented and tested. The final `1.0.0` release follows the ADR-0016 framework
gate and the public release checklist; see [`CHANGELOG.md`](CHANGELOG.md),
[`docs/release.md`](docs/release.md), and the
[latest readiness audit](docs/architecture/audits/2026-12-23-gate-adr-0016-readiness.md).

## Contributing

Issues and pull requests are welcome. Run the full check suite before opening a PR:

```bash
make check
```

If you do not use `make`, run `composer check` with PHP 8.4+.

## License

SmileCore is open-source software licensed under the [MIT License](LICENSE).
