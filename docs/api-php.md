# API PHP publik

Dokumen ini membekukan permukaan API PHP package inti SmileCore: kelas, interface,
config, command, skema database, dan bentuk output stub. Daftar ini menjadi rujukan
review perubahan sejak 2 Desember 2026. Gate ADR-0016 belum lulus, jadi versi tetap `0.x`
dan `1.0.0` baru boleh ditetapkan setelah gate; kebijakan di bawah tetap berlaku untuk
setiap rilis `0.x` dan `1.0.0-rc3`.

REST API (envelope, versi, OpenAPI) dibahas terpisah di [`api.md`](api.md).

## 1. Apa yang termasuk API publik

| Permukaan | Contoh |
|---|---|
| Kelas/interface di daftar §2 | `SmileCore\Foundation\Application`, `SmileCore\Auth\Gate` |
| Signature publik | nama method, parameter, tipe, nilai balik, exception yang didokumentasikan (§2b) |
| Config key dan default | `auth.login.max_attempts`, `api.versions`, `http.middleware` (§2c) |
| Command dan flag CLI | `bake`, `auth:install --preset`, exit code |
| Skema database auth | nama tabel/kolom di README `packages/auth` |
| Bentuk output stub dan path file | hasil `bake crud`, `make:admin` |
| Nama event dan middleware shorthand | `auth`, `can:`, `throttle:60,1`, `auth.api`, `throttle.api` |
| Bentuk envelope REST dan dokumen OpenAPI | `docs/openapi.json` |
| Composer package name dan namespace PSR-4 | `smilecore/framework` → `SmileCore\` |

Yang **bukan** API publik: apa pun bertanda `@internal`, kelas di daftar §3, anggota
`private`/`protected`, struktur array config internal, dan detail implementasi
(urutan query, format log, isi cache).

## 2. Daftar kelas dan interface publik

Kelas `final`/interface di bawah ini publik. Kelas `abstract`/non-final ditandai
**(extendable)**: boleh diperluas, tetapi method publiknya tetap kontrak.

### `smilecore/framework` — `SmileCore\`

| Namespace | Publik |
|---|---|
| `Foundation` | `Application`, `Paths`, `Version`, `ServiceProvider` (extendable) |
| `Container` | `Container`; `Exception\ContainerException`, `Exception\NotFoundException` |
| `Config` | `Config`, `Loader` |
| `Env` | `Env` |
| `Http` | `Kernel`, `Response`, `ResponseEmitter`, `Cookie`, `ClientIp`, `CloudflareRanges`, `HttpServiceProvider`, `ExceptionRenderer`; `Exception\HttpException` (extendable), `Exception\NotFoundHttpException`, `Exception\MethodNotAllowedHttpException`; `MiddlewareWithArgument` (interface), `HandleCors`, `RequestId`, `RequestLog`, `RequestSizeLimit`, `SecurityHeaders`, `StartSession`, `ThrottleRequests`, `TrustProxies`, `VerifyCsrfToken` |
| `Routing` | `Router`, `Route`, `RouteMatch`, `UrlGenerator` |
| `Database` | `Connection\Connection`, `Connection\ConnectionManager`, `DatabaseServiceProvider`; `Orm\Model` (extendable), `Orm\Builder`, `Orm\Collection`, `Orm\Relation` (extendable), `Orm\Relations\BelongsTo`, `HasMany`, `HasOne`; `Query\QueryBuilder`, `Query\Grammar`; `Schema\Blueprint`, `ColumnDefinition`, `ForeignKeyDefinition`, `Schema`; `Migration\Migration` (extendable), `Migration\Migrator`; `Seeder\Seeder` (extendable), `Seeder\SeederRunner`; `Factory\Factory` (extendable); `Pagination\Paginator`; `Exception\ModelNotFoundException`, `Exception\LazyLoadingViolationException` |
| `Api` | `ApiRequest`, `ApiResponse`, `ApiException`, `ApiServiceProvider`, `ListQuery`, `Middleware\ApiVersion` |
| `Security` | `Csrf`, `RateLimiter` |
| `Session` | `Session`, `SessionManager`, `SessionStorage` (interface), `FileSessionStorage`, `ArraySessionStorage` |
| `Cache` | `Cache`, `CacheManager`, `CacheServiceProvider`, `Store` (interface), `FileStore`, `DatabaseStore`, `ArrayStore`, `RedisStore` |
| `Queue` | `Queue`, `QueueManager`, `QueueServiceProvider`, `QueueDriver` (interface), `SyncQueueDriver`, `ArrayQueueDriver`, `DatabaseQueueDriver`, `Job` (interface), `ConfigurableJob` (interface), `QueueableJob` (extendable), `Worker`, `WorkSummary`, `QueuePayload`, `ReservedJob` |
| `Notification` | `Notification` (extendable), `Notifier`, `NotificationManager`, `NotificationServiceProvider`, `NotificationChannel` (interface), `NotificationStore` (interface), `Mailer` (interface), `WebhookSender` (interface), `FcmSender` (interface); `DatabaseChannel`, `MailChannel`, `WebhookChannel`, `FcmChannel`, `WhatsAppChannel`, `GoogleFcmSender`, `DatabaseNotificationStore`, `ArrayMailer`, `LogMailer`, `NativeMailMailer`, `StreamWebhookSender`, `NotificationTarget`, `MailMessage` |
| `Audit` | `AuditLogger`, `AuditServiceProvider`, `AuditStore` (interface), `FileAuditStore`, `DatabaseAuditStore` |
| `Storage` | `StorageManager`, `StorageServiceProvider`, `Disk`, `S3Disk`, `Upload`, `StoredFile`; `Exception\InvalidPathException`, `Exception\InvalidUploadException` |
| `Theme` | `ThemeManager` |
| `View` | `View`, `Engine`; `Exception\ViewException` |
| `Validation` | `ValidationException`, `Validator`, `FormRequest` (extendable) |
| `Schedule` | `CronExpression` |
| `Event` | `Event`, `EventDispatcher`, `EventServiceProvider`, `EventSubscriber` (interface) |
| `Diagnostics` | `Doctor`, `Check`, `Report`, `DiagnosticStatus` (enum) |
| `Exception` | `SmileException` (extendable), `ConfigurationException`, `Handler` |
| `Support` | `Str`, fungsi helper di `src/Support/helpers.php` |

### `smilecore/cli` — `SmileCore\Cli\`

| Namespace | Publik |
|---|---|
| `Application` | `Application` |
| `Command` | `Command` (extendable), `ProjectCommand` (extendable), `GeneratorCommand` (extendable), `MakeClassCommand` (extendable), dan setiap command di README `packages/cli` |
| `Generator` | `FileGenerator`, `FileExistsException` |
| `Project` | `Bootstrapper`, `ProjectDetector` |
| `Skeleton` | `Skeleton` |
| `Support` | `ExitCode`, `RouteList` |

Command konkret di namespace SmileCore\Cli\Command, semuanya `final` dan terdaftar di `smile list`:

- Proyek: `Command\NewCommand`, `Command\ServeCommand`, `Command\VersionCommand`,
  `Command\DoctorCommand`, `Command\RouteListCommand`, `Command\BenchmarkCommand`,
  `Command\ProxyCloudflareCommand`
- Generator kelas: `Command\MakeControllerCommand`, `Command\MakeModelCommand`,
  `Command\MakeMigrationCommand`, `Command\MakeMiddlewareCommand`,
  `Command\MakeRequestCommand`, `Command\MakeSeederCommand`,
  `Command\MakeFactoryCommand`, `Command\MakeJobCommand`, `Command\MakeServiceCommand`
- Generator UI & situs: `Command\MakeAdminCommand`, `Command\MakeDashboardCommand`,
  `Command\MakeLandingCommand`, `Command\MakeLandingPageCommand`
- Bake: `Command\BakeCommand`
- Migration & database: `Command\MigrateCommand`, `Command\MigrateRollbackCommand`,
  `Command\MigrateStatusCommand`, `Command\DbBackupCommand`, `Command\DbSeedCommand`,
  `Command\DbShowCommand`
- Auth & RBAC: `Command\AuthInstallCommand`, `Command\MakeRoleCommand`,
  `Command\MakePermissionCommand`, `Command\RoleGrantCommand`,
  `Command\RoleAssignCommand`, `Command\UserRolesCommand`,
  `Command\TwoFactorResetCommand`
- Email: `Command\MailTestCommand`
- REST API: `Command\ApiDocsCommand`, `Command\ApiTokenCommand`,
  `Command\ApiTokenListCommand`, `Command\ApiTokenRevokeCommand`
- Landing Studio: `Command\LandingBuildCommand`, `Command\LandingPreviewCommand`,
  `Command\LandingExportCommand`, `Command\LandingPublishCommand`,
  `Command\LandingVersionsCommand`, `Command\LandingRollbackCommand`
- Cache & config: `Command\CacheClearCommand`, `Command\ConfigCacheCommand`,
  `Command\ConfigClearCommand`, `Command\LogRotateCommand`
- Queue: `Command\QueueWorkCommand`, `Command\QueueFailedCommand`,
  `Command\QueueRetryCommand`, `Command\ScheduleRunCommand`
- Routing & storage: `Command\RouteCacheCommand`, `Command\RouteClearCommand`,
  `Command\StorageLinkCommand`
- Theme: `Command\ThemeListCommand`, `Command\ThemeCurrentCommand`,
  `Command\ThemeInstallCommand`, `Command\ThemeUseCommand`, `Command\ThemeUpdateCommand`,
  `Command\ThemeRemoveCommand`, `Command\ThemeCustomizeCommand`, `Command\ThemePreviewCommand`

### `smilecore/smile` — `SmileCore\Smile\`

`Bake`, `Field`, `FieldSet`, `SchemaFile`, `Introspector`, `GenerationPlan`,
`PlannedFile`, `Stubs`, `WriteResult`; `Exception\FileNotFoundException`,
`Exception\TableNotFoundException`.

### `smilecore/auth` — `SmileCore\Auth\`

`Auth`, `AuthSessions`, `Gate`, `Rbac`, `User` (extendable), `AuthServiceProvider`, `PasswordBroker`,
`PasswordHasher`, `PasswordPolicy`, `RememberMe`, `EmailVerification`, `LoginThrottle`,
`AuthController` (extendable), `LoginController`, `LogoutController`, `RegisterController`,
`PasswordResetController`, `EmailVerificationController`, `LoginHistory`,
`AuthInstaller`, `InstallResult`, `Api\ApiToken`, `Api\ApiTokenStore`,
`Api\IssuedApiToken`, `Mail\ResetLinkSender` (interface), `Mail\MailerResetLinkSender`,
`Mail\FileResetLinkSender`, `Mail\VerificationLinkSender` (interface),
`Mail\MailerVerificationLinkSender`, `Mail\FileVerificationLinkSender`;
`Middleware\Authenticate`, `Guest`, `Can`, `ApiAuthenticate`, `ThrottleApiToken`,
`RememberMeSession`, `Verified`, `TwoFactor`;
`Http\TwoFactorController`, `Http\TwoFactorChallengeController`, `Http\SessionController`,
`Http\ProfileController`, `Http\PasswordController`, `Http\LoginHistoryController`,
`Http\OAuthController`, `Http\UiController`;
`OAuth\OAuthClient`, `OAuth\SocialAccount`;
`Exception\TooManyAttemptsException`.

### `smilecore/ui-generator` — `SmileCore\UiGenerator\`

| Namespace | Publik |
|---|---|
| `UiGenerator` | `UiGenerator`, `Stubs` |

### `smilecore/landing-studio` — `SmileCore\LandingStudio\`

`BuildResult`, `Builder`, `ConflictException`, `EditorServer`, `LandingProject`,
`PreviewServer`, `Publisher`, `SectionLibrary`, `SectionRenderer`, `SiteDocument`,
`Templates`.

### `smilecore/theme-aurora` — `SmileCore\Theme\Aurora\`

`Aurora`; `Exception\ThemeException`.

### 2b. Signature method publik

Format baris: `Nama(param tipe $nama = optional): NilaiBalik`. `optional` berarti
parameter punya nilai default; nilai default itu sendiri tidak dibekukan di sini.
Method `__construct` selalu `: void`. Signature ini dibaca dari kode oleh
`PublicApiSignatureContractTest`.

Method atau constructor yang bertanda `@internal` tidak dicantumkan. Contohnya
`SmileCore\Http\Kernel::__construct`, yang dibuat oleh `HttpServiceProvider` dan menerima
`ArgumentResolver` (internal).

#### `smilecore/auth`

SmileCore\Auth\Api\ApiToken
  __construct(int $id, int $userId, string $name, array $abilities, ?string $expiresAt = optional, ?string $lastUsedAt = optional): void
  can(string $ability): bool
  isExpired(?DateTimeImmutable $now = optional): bool

SmileCore\Auth\Api\ApiTokenStore
  __construct(SmileCore\Database\Connection\Connection $connection, string $table = optional, int $touchIntervalSeconds = optional): void
  issue(int $userId, string $name = optional, array $abilities = optional, ?int $expiresInDays = optional): SmileCore\Auth\Api\IssuedApiToken
  find(string $plainText): ?SmileCore\Auth\Api\ApiToken
  forUser(int $userId): array
  revoke(int $id, ?int $userId = optional): bool

SmileCore\Auth\Api\IssuedApiToken
  __construct(string $plainText, SmileCore\Auth\Api\ApiToken $token): void

SmileCore\Auth\Auth
  __construct(array $config, SmileCore\Auth\LoginThrottle $throttle, SmileCore\Auth\PasswordHasher $hasher, SmileCore\Session\SessionManager $sessions, ?SmileCore\Auth\AuthSessions $authSessions = optional, ?SmileCore\Auth\LoginHistory $history = optional): void
  user(SmileCore\Session\Session $session): ?SmileCore\Auth\User
  check(SmileCore\Session\Session $session): bool
  guest(SmileCore\Session\Session $session): bool
  attempt(SmileCore\Session\Session $session, string $email, string $password, string $ip, ?string $userAgent = optional): ?SmileCore\Auth\User
  login(SmileCore\Session\Session $session, SmileCore\Auth\User $user, ?string $ip = optional, ?string $userAgent = optional): void
  logout(SmileCore\Session\Session $session): void
  rehashPassword(SmileCore\Session\Session $session, SmileCore\Auth\User $user, string $password): void
  userModel(): string

SmileCore\Auth\AuthServiceProvider
  register(): void

SmileCore\Auth\AuthSessions
  __construct(SmileCore\Database\Connection\Connection $connection, int $retentionDays = optional): void
  register(SmileCore\Session\Session $session, int $userId, ?string $ip = optional, ?string $userAgent = optional): void
  active(SmileCore\Session\Session $session): bool
  revoke(SmileCore\Session\Session $session): void
  rotate(string $oldSessionId, string $newSessionId): void
  revokeOthers(SmileCore\Session\Session $session, int $userId): int
  allForUser(int $userId, SmileCore\Session\Session $session): array
  revokeById(int $id, int $userId): bool
  prune(): int

SmileCore\Auth\EmailVerification
  __construct(SmileCore\Database\Connection\Connection $connection, string $key, int $expiresMinutes = optional, string $userModel = optional): void
  issue(SmileCore\Auth\User $user): string
  consume(string $token): ?SmileCore\Auth\User
  static isVerified(SmileCore\Auth\User $user): bool

SmileCore\Auth\Exception\TooManyAttemptsException
  __construct(int $retryAfterSeconds): void

SmileCore\Auth\Gate
  __construct(SmileCore\Auth\Rbac $rbac): void
  define(string $ability, Closure $callback): void
  allows(?SmileCore\Auth\User $user, string $ability, mixed $resource = optional): bool
  denies(?SmileCore\Auth\User $user, string $ability, mixed $resource = optional): bool

SmileCore\Auth\Http\AuthController
  __construct(SmileCore\View\Engine $views, SmileCore\Security\Csrf $csrf): void

SmileCore\Auth\Http\EmailVerificationController
  __construct(SmileCore\Auth\EmailVerification $verification, SmileCore\Auth\Mail\VerificationLinkSender $sender, SmileCore\Foundation\Application $app, SmileCore\Auth\Auth $auth, SmileCore\Auth\RememberMe $remember, SmileCore\View\Engine $views, SmileCore\Security\Csrf $csrf): void
  verify(Psr\Http\Message\ServerRequestInterface $request, SmileCore\Session\Session $session, string $token): Psr\Http\Message\ResponseInterface
  resend(Psr\Http\Message\ServerRequestInterface $request, SmileCore\Session\Session $session): Psr\Http\Message\ResponseInterface

SmileCore\Auth\Http\LoginController
  __construct(SmileCore\Auth\Auth $auth, SmileCore\Auth\RememberMe $remember, SmileCore\Auth\TwoFactor $twoFactor, SmileCore\Foundation\Application $app, SmileCore\View\Engine $views, SmileCore\Security\Csrf $csrf): void
  show(Psr\Http\Message\ServerRequestInterface $request, SmileCore\Session\Session $session): Psr\Http\Message\ResponseInterface
  store(Psr\Http\Message\ServerRequestInterface $request, SmileCore\Session\Session $session): Psr\Http\Message\ResponseInterface

SmileCore\Auth\Http\LoginHistoryController
  __construct(SmileCore\View\Engine $views, SmileCore\Security\Csrf $csrf, SmileCore\Auth\Auth $auth, SmileCore\Auth\LoginHistory $history): void
  index(Psr\Http\Message\ServerRequestInterface $request, SmileCore\Session\Session $session): Psr\Http\Message\ResponseInterface

SmileCore\Auth\Http\PasswordController
  __construct(SmileCore\View\Engine $views, SmileCore\Security\Csrf $csrf, SmileCore\Auth\Auth $auth, SmileCore\Auth\PasswordHasher $hasher, SmileCore\Auth\PasswordPolicy $policy, SmileCore\Auth\AuthSessions $sessions, SmileCore\Auth\RememberMe $remember): void
  show(Psr\Http\Message\ServerRequestInterface $request, SmileCore\Session\Session $session): Psr\Http\Message\ResponseInterface
  update(Psr\Http\Message\ServerRequestInterface $request, SmileCore\Session\Session $session): Psr\Http\Message\ResponseInterface

SmileCore\Auth\Http\ProfileController
  __construct(SmileCore\View\Engine $views, SmileCore\Security\Csrf $csrf, SmileCore\Auth\Auth $auth, SmileCore\Foundation\Application $app, SmileCore\Auth\EmailVerification $verification, SmileCore\Auth\Mail\VerificationLinkSender $verificationLinks): void
  show(Psr\Http\Message\ServerRequestInterface $request, SmileCore\Session\Session $session): Psr\Http\Message\ResponseInterface
  update(Psr\Http\Message\ServerRequestInterface $request, SmileCore\Session\Session $session): Psr\Http\Message\ResponseInterface

SmileCore\Auth\Http\LogoutController
  __construct(SmileCore\Auth\Auth $auth, SmileCore\Auth\RememberMe $remember): void
  destroy(Psr\Http\Message\ServerRequestInterface $request, SmileCore\Session\Session $session): Psr\Http\Message\ResponseInterface

SmileCore\Auth\Http\OAuthController
  __construct(SmileCore\View\Engine $views, SmileCore\Security\Csrf $csrf, SmileCore\Auth\Auth $auth, SmileCore\Auth\OAuth\OAuthClient $oauth, SmileCore\Auth\OAuth\SocialAccount $social, SmileCore\Auth\TwoFactor $twoFactor, SmileCore\Auth\PasswordHasher $hasher, SmileCore\Foundation\Application $app): void
  redirect(Psr\Http\Message\ServerRequestInterface $request, SmileCore\Session\Session $session, string $provider): Psr\Http\Message\ResponseInterface
  callback(Psr\Http\Message\ServerRequestInterface $request, SmileCore\Session\Session $session, string $provider): Psr\Http\Message\ResponseInterface

SmileCore\Auth\Http\UiController
  show(Psr\Http\Message\ServerRequestInterface $request, SmileCore\Session\Session $session): Psr\Http\Message\ResponseInterface

SmileCore\Auth\Http\PasswordResetController
  __construct(SmileCore\Auth\PasswordBroker $broker, SmileCore\Auth\PasswordPolicy $policy, SmileCore\Auth\Mail\ResetLinkSender $sender, SmileCore\Foundation\Application $app, SmileCore\View\Engine $views, SmileCore\Security\Csrf $csrf): void
  showRequest(SmileCore\Session\Session $session): Psr\Http\Message\ResponseInterface
  send(Psr\Http\Message\ServerRequestInterface $request, SmileCore\Session\Session $session): Psr\Http\Message\ResponseInterface
  showReset(Psr\Http\Message\ServerRequestInterface $request, SmileCore\Session\Session $session, string $token): Psr\Http\Message\ResponseInterface
  reset(Psr\Http\Message\ServerRequestInterface $request, SmileCore\Session\Session $session): Psr\Http\Message\ResponseInterface

SmileCore\Auth\Http\RegisterController
  __construct(SmileCore\Auth\Auth $auth, SmileCore\Auth\PasswordPolicy $policy, SmileCore\Auth\PasswordHasher $hasher, SmileCore\Auth\EmailVerification $verification, SmileCore\Auth\Mail\VerificationLinkSender $verificationSender, SmileCore\Foundation\Application $app, SmileCore\View\Engine $views, SmileCore\Security\Csrf $csrf): void
  show(SmileCore\Session\Session $session): Psr\Http\Message\ResponseInterface
  store(Psr\Http\Message\ServerRequestInterface $request, SmileCore\Session\Session $session): Psr\Http\Message\ResponseInterface

SmileCore\Auth\Http\SessionController
  __construct(SmileCore\View\Engine $views, SmileCore\Security\Csrf $csrf, SmileCore\Auth\Auth $auth, SmileCore\Auth\AuthSessions $sessions): void
  index(Psr\Http\Message\ServerRequestInterface $request, SmileCore\Session\Session $session): Psr\Http\Message\ResponseInterface
  destroy(Psr\Http\Message\ServerRequestInterface $request, SmileCore\Session\Session $session): Psr\Http\Message\ResponseInterface
  destroyOthers(Psr\Http\Message\ServerRequestInterface $request, SmileCore\Session\Session $session): Psr\Http\Message\ResponseInterface

SmileCore\Auth\Http\TwoFactorChallengeController
  __construct(SmileCore\Auth\TwoFactor $twoFactor, SmileCore\Auth\Auth $auth, SmileCore\Auth\RememberMe $remember, SmileCore\View\Engine $views, SmileCore\Security\Csrf $csrf): void
  show(Psr\Http\Message\ServerRequestInterface $request, SmileCore\Session\Session $session): Psr\Http\Message\ResponseInterface
  showEnrollment(Psr\Http\Message\ServerRequestInterface $request, SmileCore\Session\Session $session): Psr\Http\Message\ResponseInterface
  storeEnrollment(Psr\Http\Message\ServerRequestInterface $request, SmileCore\Session\Session $session): Psr\Http\Message\ResponseInterface
  store(Psr\Http\Message\ServerRequestInterface $request, SmileCore\Session\Session $session): Psr\Http\Message\ResponseInterface

SmileCore\Auth\Http\TwoFactorController
  __construct(SmileCore\Auth\TwoFactor $twoFactor, SmileCore\Auth\Auth $auth, SmileCore\Auth\PasswordHasher $hasher, SmileCore\View\Engine $views, SmileCore\Security\Csrf $csrf): void
  show(Psr\Http\Message\ServerRequestInterface $request, SmileCore\Session\Session $session): Psr\Http\Message\ResponseInterface
  enable(Psr\Http\Message\ServerRequestInterface $request, SmileCore\Session\Session $session): Psr\Http\Message\ResponseInterface
  confirm(Psr\Http\Message\ServerRequestInterface $request, SmileCore\Session\Session $session): Psr\Http\Message\ResponseInterface
  disable(Psr\Http\Message\ServerRequestInterface $request, SmileCore\Session\Session $session): Psr\Http\Message\ResponseInterface
  recoveryCodes(Psr\Http\Message\ServerRequestInterface $request, SmileCore\Session\Session $session): Psr\Http\Message\ResponseInterface

SmileCore\Auth\Install\AuthInstaller
  __construct(string $basePath): void
  install(bool $registration = optional, bool $ui = optional): SmileCore\Auth\Install\InstallResult
  migrationPath(bool $registration = optional): string

SmileCore\Auth\Install\InstallResult
  __construct(array $written, array $skipped, array $merged): void

SmileCore\Auth\LoginHistory
  __construct(SmileCore\Database\Connection\Connection $connection, int $retentionDays = optional): void
  record(?int $userId, string $email, ?string $ip, ?string $userAgent, bool $success): void
  forUser(int $userId, int $limit = optional): array
  prune(): int

SmileCore\Auth\LoginThrottle
  __construct(SmileCore\Database\Connection\Connection $connection, int $maxAttempts = optional, int $decaySeconds = optional, int $pruneEvery = optional, int $accountMaxAttempts = optional): void
  ensureNotBlocked(string $email, string $ip): void
  retryAfter(string $email, string $ip): int
  record(string $email, string $ip, bool $success): void

SmileCore\Auth\Mail\FileResetLinkSender
  __construct(string $file): void
  send(string $email, string $url): void

SmileCore\Auth\Mail\FileVerificationLinkSender
  __construct(string $file): void
  send(string $email, string $url): void

SmileCore\Auth\Mail\MailerResetLinkSender
  __construct(SmileCore\Notification\Mailer $mailer): void
  send(string $email, string $url): void

SmileCore\Auth\Mail\MailerVerificationLinkSender
  __construct(SmileCore\Notification\Mailer $mailer): void
  send(string $email, string $url): void

SmileCore\Auth\Mail\ResetLinkSender
  send(string $email, string $url): void

SmileCore\Auth\Mail\VerificationLinkSender
  send(string $email, string $url): void

SmileCore\Auth\Middleware\ApiAuthenticate
  __construct(SmileCore\Auth\Api\ApiTokenStore $tokens, string $userModel = optional): void
  withArgument(string $argument): self
  process(Psr\Http\Message\ServerRequestInterface $request, Psr\Http\Server\RequestHandlerInterface $handler): Psr\Http\Message\ResponseInterface

SmileCore\Auth\Middleware\Authenticate
  __construct(SmileCore\Auth\Auth $auth, string $loginPath = optional): void
  process(Psr\Http\Message\ServerRequestInterface $request, Psr\Http\Server\RequestHandlerInterface $handler): Psr\Http\Message\ResponseInterface

SmileCore\Auth\Middleware\Can
  __construct(SmileCore\Auth\Auth $auth, SmileCore\Auth\Gate $gate): void
  withArgument(string $argument): self
  process(Psr\Http\Message\ServerRequestInterface $request, Psr\Http\Server\RequestHandlerInterface $handler): Psr\Http\Message\ResponseInterface

SmileCore\Auth\Middleware\Guest
  __construct(SmileCore\Auth\Auth $auth, string $homePath = optional): void
  process(Psr\Http\Message\ServerRequestInterface $request, Psr\Http\Server\RequestHandlerInterface $handler): Psr\Http\Message\ResponseInterface

SmileCore\Auth\Middleware\RememberMeSession
  __construct(SmileCore\Auth\RememberMe $remember, SmileCore\Auth\Auth $auth, ?SmileCore\Auth\TwoFactor $twoFactor = optional): void
  process(Psr\Http\Message\ServerRequestInterface $request, Psr\Http\Server\RequestHandlerInterface $handler): Psr\Http\Message\ResponseInterface

SmileCore\Auth\Middleware\Verified
  __construct(SmileCore\Auth\Auth $auth, string $loginPath = optional): void
  process(Psr\Http\Message\ServerRequestInterface $request, Psr\Http\Server\RequestHandlerInterface $handler): Psr\Http\Message\ResponseInterface

SmileCore\Auth\Middleware\ThrottleApiToken
  __construct(SmileCore\Security\RateLimiter $limiter, int $maxAttempts = optional, int $decaySeconds = optional): void
  process(Psr\Http\Message\ServerRequestInterface $request, Psr\Http\Server\RequestHandlerInterface $handler): Psr\Http\Message\ResponseInterface

SmileCore\Auth\OAuth\OAuthClient
  __construct(array $providers = optional, bool $enabled = optional, ?Closure $transport = optional): void
  enabled(): bool
  hasProvider(string $name): bool
  authorizationUrl(string $provider, string $state): string
  exchangeCode(string $provider, string $code): string
  fetchUser(string $provider, string $accessToken): array

SmileCore\Auth\OAuth\SocialAccount
  __construct(SmileCore\Database\Connection\Connection $connection, string $table = optional): void
  findUserId(string $provider, string $providerUid): ?int
  link(int $userId, string $provider, string $providerUid, ?string $email, ?string $name): void

SmileCore\Auth\PasswordBroker
  __construct(SmileCore\Database\Connection\Connection $connection, SmileCore\Auth\PasswordHasher $hasher, string $userModel, int $expiresMinutes = optional): void
  create(string $email): ?string
  consume(string $email, string $token, string $newPassword): bool

SmileCore\Auth\PasswordHasher
  hash(string $password): string
  verify(string $password, string $hash): bool
  needsRehash(string $hash): bool

SmileCore\Auth\PasswordPolicy
  __construct(int $minimumLength = optional): void
  validate(string $password, ?string $email = optional, ?string $name = optional): array

SmileCore\Auth\RememberMe
  __construct(SmileCore\Database\Connection\Connection $connection, array $config = optional): void
  enabled(): bool
  cookieName(): string
  lifetimeDays(): int
  issue(SmileCore\Auth\User $user): string
  consume(string $value, SmileCore\Session\Session $session, SmileCore\Auth\Auth $auth): ?SmileCore\Auth\User
  user(string $value, SmileCore\Auth\Auth $auth): ?SmileCore\Auth\User
  revoke(string $value): void
  revokeUser(int $userId): void
  cookie(string $value, bool $secure): SmileCore\Http\Cookie
  forgetCookie(bool $secure): SmileCore\Http\Cookie

SmileCore\Auth\TwoFactor
  __construct(SmileCore\Database\Connection\Connection $connection, string $key, array $config = optional, string $userModel = optional, ?SmileCore\Auth\Rbac $rbac = optional): void
  enabled(): bool
  requiredFor(SmileCore\Auth\User $user): bool
  isEnabledFor(SmileCore\Auth\User $user): bool
  beginEnrollment(SmileCore\Auth\User $user): string
  confirmEnrollment(SmileCore\Auth\User $user, string $code): ?array
  disable(SmileCore\Auth\User $user): void
  regenerateRecoveryCodes(SmileCore\Auth\User $user, string $code): ?array
  remainingRecoveryCodes(SmileCore\Auth\User $user): int
  verify(SmileCore\Auth\User $user, string $code): bool
  verifyRecoveryCode(SmileCore\Auth\User $user, string $code): bool
  beginPending(SmileCore\Session\Session $session, SmileCore\Auth\User $user, bool $remember = optional): void
  beginPendingEnrollment(SmileCore\Session\Session $session, SmileCore\Auth\User $user, bool $remember = optional): string
  pending(SmileCore\Session\Session $session): ?array
  pendingUser(SmileCore\Session\Session $session): ?SmileCore\Auth\User
  recordFailedAttempt(SmileCore\Session\Session $session): void
  clearPending(SmileCore\Session\Session $session): void
  retryAfterFailedChallenge(SmileCore\Auth\User $user, string $ip): int
  recordFailedChallenge(SmileCore\Auth\User $user, string $ip): void
  clearFailedChallenges(SmileCore\Auth\User $user, string $ip): void

SmileCore\Auth\Rbac
  __construct(SmileCore\Database\Connection\Connection $connection): void
  roles(int $userId): array
  hasRole(int $userId, string $role): bool
  isSystem(int $userId): bool
  permissions(int $userId): array
  hasPermission(int $userId, string $permission): bool

SmileCore\Auth\User
  hasRole(string $role): bool
  hasPermission(string $permission): bool
  roles(): array
  permissions(): array
  isActive(): bool

#### `smilecore/smile`

SmileCore\Smile\Bake
  __construct(string $basePath, ?SmileCore\Smile\Stubs $stubs = optional): void
  model(SmileCore\Smile\FieldSet $fields): SmileCore\Smile\GenerationPlan
  crud(SmileCore\Smile\FieldSet $fields, bool $withApi = optional): SmileCore\Smile\GenerationPlan
  api(SmileCore\Smile\FieldSet $fields): SmileCore\Smile\GenerationPlan
  relation(string $modelName, string $type, string $related, ?string $foreignKey = optional): SmileCore\Smile\GenerationPlan
  migration(string $name): SmileCore\Smile\GenerationPlan
  controller(string $name): SmileCore\Smile\GenerationPlan

SmileCore\Smile\Exception\FileNotFoundException
  static forPath(string $path): self

SmileCore\Smile\Exception\TableNotFoundException
  static forTable(string $table): self

SmileCore\Smile\Field
  __construct(string $name, string $type = optional, ?int $length = optional, ?int $scale = optional, bool $nullable = optional, bool $unique = optional, bool $index = optional, bool $hasDefault = optional, mixed $default = optional, array $values = optional, ?string $references = optional, bool $required = optional, ?string $onDelete = optional): void
  static fromArray(string $name, array $definition): self
  toArray(): array
  label(): string
  cast(): ?string
  isRelation(): bool
  relationTable(): ?string
  relationColumn(): string
  foreignKeyLine(): ?string
  validationRules(): string
  inputType(): string
  isNumeric(): bool
  isSearchable(): bool
  isFilterable(): bool
  migrationLine(): string
  factoryValue(): string
  static export(mixed $value): string

SmileCore\Smile\FieldSet
  __construct(string $table, string $model, array $fields, bool $timestamps = optional, string $primaryKey = optional, bool $fromDatabase = optional): void
  static fromArray(array $definition): self
  static defaultFor(string $model, string $table): self
  fillable(): array
  casts(): array
  rules(): array
  columnNames(): array
  nullableFields(): array
  searchField(): ?SmileCore\Smile\Field
  filterFields(): array
  sortableColumns(): array
  migrationBody(): string
  toArray(): array
  toPhpFile(): string

SmileCore\Smile\GenerationPlan
  addFile(string $path, string $contents, bool $optional = optional): void
  addBlock(string $path, string $id, string $contents, string $template): void
  addImport(string $path, string $import): void
  addArrayEntry(string $path, string $key, string $value): void
  note(string $note): void
  files(): array
  isEmpty(): bool
  blockPaths(): array
  write(string $basePath, bool $force = optional): SmileCore\Smile\WriteResult

SmileCore\Smile\Introspector
  __construct(SmileCore\Database\Connection\Connection $connection): void
  tables(): array
  table(string $table): SmileCore\Smile\FieldSet

SmileCore\Smile\PlannedFile
  __construct(string $path, string $contents, bool $optional = optional): void

SmileCore\Smile\SchemaFile
  __construct(string $basePath): void
  path(string $table): string
  exists(string $table): bool
  load(string $table): ?SmileCore\Smile\FieldSet

SmileCore\Smile\Stubs
  __construct(string $path): void
  static default(): self
  render(string $name, array $replacements): string

SmileCore\Smile\WriteResult
  __construct(array $written = optional, array $skipped = optional, array $conflicts = optional, array $backups = optional, array $notes = optional): void
  successful(): bool

#### `smilecore/cli`

SmileCore\Cli\Application
  __construct(): void

SmileCore\Cli\Command\ApiDocsCommand

SmileCore\Cli\Command\ApiTokenCommand

SmileCore\Cli\Command\ApiTokenListCommand

SmileCore\Cli\Command\ApiTokenRevokeCommand

SmileCore\Cli\Command\AuthInstallCommand

SmileCore\Cli\Command\BakeCommand

SmileCore\Cli\Command\BenchmarkCommand

SmileCore\Cli\Command\CacheClearCommand

SmileCore\Cli\Command\Command

SmileCore\Cli\Command\ConfigCacheCommand

SmileCore\Cli\Command\ConfigClearCommand

SmileCore\Cli\Command\DbBackupCommand

SmileCore\Cli\Command\DbSeedCommand

SmileCore\Cli\Command\DbShowCommand

SmileCore\Cli\Command\DoctorCommand

SmileCore\Cli\Command\GeneratorCommand

SmileCore\Cli\Command\LandingBuildCommand

SmileCore\Cli\Command\LandingExportCommand

SmileCore\Cli\Command\LandingPreviewCommand

SmileCore\Cli\Command\LandingPublishCommand

SmileCore\Cli\Command\LandingRollbackCommand

SmileCore\Cli\Command\LandingVersionsCommand

SmileCore\Cli\Command\LogRotateCommand

SmileCore\Cli\Command\MailTestCommand

SmileCore\Cli\Command\MakeAdminCommand

SmileCore\Cli\Command\MakeClassCommand

SmileCore\Cli\Command\MakeControllerCommand

SmileCore\Cli\Command\MakeDashboardCommand

SmileCore\Cli\Command\MakeFactoryCommand

SmileCore\Cli\Command\MakeJobCommand

SmileCore\Cli\Command\MakeLandingCommand

SmileCore\Cli\Command\MakeLandingPageCommand

SmileCore\Cli\Command\MakeMiddlewareCommand

SmileCore\Cli\Command\MakeMigrationCommand

SmileCore\Cli\Command\MakeModelCommand

SmileCore\Cli\Command\MakePermissionCommand

SmileCore\Cli\Command\MakeRequestCommand

SmileCore\Cli\Command\MakeRoleCommand

SmileCore\Cli\Command\MakeSeederCommand

SmileCore\Cli\Command\MakeServiceCommand

SmileCore\Cli\Command\MigrateCommand

SmileCore\Cli\Command\MigrateRollbackCommand

SmileCore\Cli\Command\MigrateStatusCommand

SmileCore\Cli\Command\NewCommand

SmileCore\Cli\Command\ProjectCommand

SmileCore\Cli\Command\ProxyCloudflareCommand

SmileCore\Cli\Command\QueueFailedCommand

SmileCore\Cli\Command\QueueRetryCommand

SmileCore\Cli\Command\QueueWorkCommand

SmileCore\Cli\Command\RoleAssignCommand

SmileCore\Cli\Command\RoleGrantCommand

SmileCore\Cli\Command\RouteCacheCommand

SmileCore\Cli\Command\RouteClearCommand

SmileCore\Cli\Command\RouteListCommand

SmileCore\Cli\Command\ScheduleRunCommand

SmileCore\Cli\Command\ServeCommand

SmileCore\Cli\Command\StorageLinkCommand

SmileCore\Cli\Command\ThemeCurrentCommand

SmileCore\Cli\Command\ThemeCustomizeCommand

SmileCore\Cli\Command\ThemeInstallCommand

SmileCore\Cli\Command\ThemeListCommand

SmileCore\Cli\Command\ThemePreviewCommand

SmileCore\Cli\Command\ThemeRemoveCommand

SmileCore\Cli\Command\ThemeUpdateCommand

SmileCore\Cli\Command\ThemeUseCommand

SmileCore\Cli\Command\TwoFactorResetCommand

SmileCore\Cli\Command\UserRolesCommand

SmileCore\Cli\Command\VersionCommand

SmileCore\Cli\Generator\FileExistsException

SmileCore\Cli\Generator\FileGenerator
  __construct(string $stubPath): void
  write(string $path, string $stub, array $replacements): void
  stub(string $name): string

SmileCore\Cli\Project\Bootstrapper
  boot(string $basePath): SmileCore\Foundation\Application

SmileCore\Cli\Project\ProjectDetector
  static detect(?string $start = optional): ?string

SmileCore\Cli\Skeleton\Skeleton
  static locate(): self
  path(): string
  packagesPath(): string
  create(string $target, array $variables): int
  render(string $contents, array $variables): string

SmileCore\Cli\Support\ExitCode

SmileCore\Cli\Support\RouteList
  static rows(SmileCore\Routing\Router $router): array

#### `smilecore/framework`

SmileCore\Api\ApiException
  __construct(string $errorCode, string $message, int $status = optional, array $details = optional, array $headers = optional): void
  static invalidJson(string $message = optional): self
  static notFound(string $message = optional): self
  static unauthorized(string $message = optional): self
  static forbidden(string $message = optional): self

SmileCore\Api\ApiRequest
  static version(Psr\Http\Message\ServerRequestInterface $request): string
  static json(Psr\Http\Message\ServerRequestInterface $request): array

SmileCore\Api\ApiResponse
  static data(mixed $data, int $status = optional, array $meta = optional, array $headers = optional): Psr\Http\Message\ResponseInterface
  static created(mixed $data, ?string $location = optional): Psr\Http\Message\ResponseInterface
  static noContent(): Psr\Http\Message\ResponseInterface
  static paginated(SmileCore\Database\Pagination\Paginator $page, callable $transform, array $meta = optional): Psr\Http\Message\ResponseInterface
  static pagination(SmileCore\Database\Pagination\Paginator $page): array
  static error(string $code, string $message, int $status = optional, array $details = optional, ?string $requestId = optional, array $headers = optional): Psr\Http\Message\ResponseInterface

SmileCore\Api\ApiServiceProvider
  register(): void
  boot(): void

SmileCore\Api\ListQuery
  static fromRequest(Psr\Http\Message\ServerRequestInterface $request, array $options = optional): self
  apply(SmileCore\Database\Query\QueryBuilder $query): SmileCore\Database\Query\QueryBuilder
  paginate(SmileCore\Database\Query\QueryBuilder $query): SmileCore\Database\Pagination\Paginator
  meta(SmileCore\Database\Pagination\Paginator $page): array

SmileCore\Api\Middleware\ApiVersion
  __construct(string $version, bool $deprecated = optional, ?string $sunset = optional): void
  process(Psr\Http\Message\ServerRequestInterface $request, Psr\Http\Server\RequestHandlerInterface $handler): Psr\Http\Message\ResponseInterface

SmileCore\Audit\AuditLogger
  __construct(SmileCore\Audit\AuditStore $store, array $config = optional): void
  record(string $action, ?string $resource = optional, array $metadata = optional, string $result = optional, ?string $actor = optional, ?string $ip = optional): void

SmileCore\Audit\AuditServiceProvider
  register(): void

SmileCore\Audit\AuditStore
  write(array $entry): void

SmileCore\Audit\DatabaseAuditStore
  __construct(SmileCore\Database\Connection\Connection $connection, string $table = optional): void
  write(array $entry): void

SmileCore\Audit\FileAuditStore
  __construct(string $path): void
  write(array $entry): void

SmileCore\Cache\ArrayStore
  get(string $key, mixed $default = optional): mixed
  put(string $key, mixed $value, int $seconds): void
  forget(string $key): bool
  has(string $key): bool
  flush(): void
  increment(string $key, int $amount = optional, int $seconds = optional): int
  incrementWindow(string $key, int $seconds): array

SmileCore\Cache\Cache
  __construct(SmileCore\Cache\Store $store, string $prefix = optional): void
  get(string $key, mixed $default = optional): mixed
  put(string $key, mixed $value, int $seconds = optional): void
  forever(string $key, mixed $value): void
  remember(string $key, int $seconds, callable $callback): mixed
  rememberForever(string $key, callable $callback): mixed
  has(string $key): bool
  forget(string $key): bool
  flush(): void
  increment(string $key, int $amount = optional, int $seconds = optional): int
  incrementWindow(string $key, int $seconds): array
  store(): SmileCore\Cache\Store

SmileCore\Cache\CacheManager
  __construct(array $config, string $basePath, ?SmileCore\Database\Connection\Connection $database = optional): void
  cache(?string $name = optional): SmileCore\Cache\Cache
  defaultStore(): string

SmileCore\Cache\CacheServiceProvider
  register(): void

SmileCore\Cache\DatabaseStore
  __construct(SmileCore\Database\Connection\Connection $connection, string $table = optional): void
  get(string $key, mixed $default = optional): mixed
  put(string $key, mixed $value, int $seconds): void
  forget(string $key): bool
  has(string $key): bool
  flush(): void
  increment(string $key, int $amount = optional, int $seconds = optional): int
  incrementWindow(string $key, int $seconds): array

SmileCore\Cache\FileStore
  __construct(string $directory): void
  get(string $key, mixed $default = optional): mixed
  put(string $key, mixed $value, int $seconds): void
  forget(string $key): bool
  has(string $key): bool
  flush(): void
  increment(string $key, int $amount = optional, int $seconds = optional): int
  incrementWindow(string $key, int $seconds): array

SmileCore\Cache\RedisStore
  __construct(array $config = optional, ?Closure $transport = optional): void
  get(string $key, mixed $default = optional): mixed
  put(string $key, mixed $value, int $seconds): void
  forget(string $key): bool
  has(string $key): bool
  flush(): void
  increment(string $key, int $amount = optional, int $seconds = optional): int
  incrementWindow(string $key, int $seconds): array
  __destruct(): void

SmileCore\Cache\Store
  get(string $key, mixed $default = optional): mixed
  put(string $key, mixed $value, int $seconds): void
  forget(string $key): bool
  has(string $key): bool
  flush(): void
  increment(string $key, int $amount = optional, int $seconds = optional): int
  incrementWindow(string $key, int $seconds): array

SmileCore\Config\Config
  __construct(array $items = optional): void
  get(string $key, mixed $default = optional): mixed
  has(string $key): bool
  string(string $key, string $default = optional): string
  bool(string $key, bool $default = optional): bool
  int(string $key, int $default = optional): int
  set(string $key, mixed $value): void
  all(): array
  merge(array $items): void

SmileCore\Config\Loader
  load(string $directory): array

SmileCore\Container\Container
  bind(string $id, Closure $factory): void
  singleton(string $id, Closure $factory): void
  instance(string $id, object $instance): void
  has(string $id): bool
  get(string $id): mixed

SmileCore\Container\Exception\ContainerException
  static cannotResolve(string $id, string $reason): self
  static circularDependency(string $id): self

SmileCore\Container\Exception\NotFoundException
  static forId(string $id): self

SmileCore\Database\Connection\Connection
  __construct(array $config, string $name = optional): void
  pdo(): PDO
  select(string $sql, array $bindings = optional): array
  selectOne(string $sql, array $bindings = optional): ?array
  statement(string $sql, array $bindings = optional): int
  transaction(Closure $callback): mixed
  beginTransaction(): void
  commit(): void
  rollBack(): void
  lastInsertId(): string
  table(string $table): SmileCore\Database\Query\QueryBuilder
  name(): string
  driver(): string
  database(): string
  enableQueryLog(): void
  disableQueryLog(): void
  queryCount(): int
  resetQueryCount(): void
  queryLog(): array

SmileCore\Database\Connection\ConnectionManager
  __construct(array $connections, string $default = optional): void
  connection(?string $name = optional): SmileCore\Database\Connection\Connection
  defaultName(): string

SmileCore\Database\DatabaseServiceProvider
  register(): void

SmileCore\Database\Exception\LazyLoadingViolationException
  static forRelation(string $model, string $relation): self

SmileCore\Database\Exception\ModelNotFoundException
  static forId(string $model, mixed $id): self

SmileCore\Database\Factory\Factory
  static setConnectionResolver(Closure $resolver): void
  definition(): array
  make(array $attributes = optional): array
  create(array $attributes = optional): array
  createMany(int $count, array $attributes = optional): array
  tableName(): string

SmileCore\Database\Migration\Migration
  up(SmileCore\Database\Schema\Schema $schema): void
  down(SmileCore\Database\Schema\Schema $schema): void

SmileCore\Database\Migration\Migrator
  __construct(SmileCore\Database\Connection\Connection $connection, SmileCore\Database\Schema\Schema $schema, string $path): void
  run(): array
  rollback(int $steps = optional): array
  pending(): array
  status(): array
  ensureRepository(): void
  files(): array

SmileCore\Database\Orm\Builder
  __construct(string $modelClass, SmileCore\Database\Query\QueryBuilder $query): void
  where(string $column, mixed $operatorOrValue, mixed $value = optional): self
  orWhere(string $column, mixed $operatorOrValue, mixed $value = optional): self
  whereNull(string $column): self
  whereNotNull(string $column): self
  whereIn(string $column, array $values): self
  orderBy(string $column, string $direction = optional): self
  limit(int $limit): self
  offset(int $offset): self
  with(array|string $relations): self
  get(): SmileCore\Database\Orm\Collection
  first(): ?SmileCore\Database\Orm\Model
  find(mixed $id): ?SmileCore\Database\Orm\Model
  count(): int
  paginate(int $perPage = optional, int $page = optional): SmileCore\Database\Pagination\Paginator
  exists(): bool
  value(string $column): mixed
  pluck(string $column): array
  create(array $attributes): SmileCore\Database\Orm\Model
  update(array $attributes): int
  delete(): int
  toSql(): array

SmileCore\Database\Orm\Collection
  __construct(array $items = optional): void
  all(): array
  first(): ?SmileCore\Database\Orm\Model
  count(): int
  isEmpty(): bool
  toArray(): array
  map(Closure $callback): array
  each(Closure $callback): void
  pluck(string $attribute): array
  getIterator(): Traversable
  offsetExists(mixed $offset): bool
  offsetGet(mixed $offset): ?SmileCore\Database\Orm\Model
  offsetSet(mixed $offset, mixed $value): void
  offsetUnset(mixed $offset): void

SmileCore\Database\Orm\Model
  __construct(array $attributes = optional): void
  static setConnectionResolver(Closure $resolver): void
  static preventLazyLoading(bool $value = optional): void
  static preventsLazyLoading(): bool
  static hydrate(array $row): static
  static query(): SmileCore\Database\Orm\Builder
  static find(mixed $id): ?static
  static findOrFail(mixed $id): static
  static create(array $attributes): static
  static all(): SmileCore\Database\Orm\Collection
  static resolveConnection(?string $name = optional): SmileCore\Database\Connection\Connection
  getTable(): string
  getKeyName(): string
  getKey(): mixed
  exists(): bool
  fill(array $attributes): void
  setAttribute(string $key, mixed $value): void
  getAttribute(string $key): mixed
  __get(string $key): mixed
  __set(string $key, mixed $value): void
  __isset(string $key): bool
  setRelation(string $name, mixed $value): void
  relationLoaded(string $name): bool
  relationInstance(string $name): SmileCore\Database\Orm\Relation
  save(): bool
  update(array $attributes): bool
  delete(): bool
  refresh(): static
  toArray(): array
  hasMany(string $relatedClass, ?string $foreignKey = optional, ?string $localKey = optional): SmileCore\Database\Orm\Relations\HasMany
  hasOne(string $relatedClass, ?string $foreignKey = optional, ?string $localKey = optional): SmileCore\Database\Orm\Relations\HasOne
  belongsTo(string $relatedClass, ?string $foreignKey = optional, ?string $ownerKey = optional): SmileCore\Database\Orm\Relations\BelongsTo
  isFillable(string $key): bool

SmileCore\Database\Orm\Relation
  __construct(SmileCore\Database\Orm\Model $parent, string $relatedClass, string $foreignKey, string $ownerKey): void
  getResults(): SmileCore\Database\Orm\Model|SmileCore\Database\Orm\Collection|null
  eagerResults(array $models): array

SmileCore\Database\Orm\Relations\BelongsTo
  getResults(): ?SmileCore\Database\Orm\Model
  eagerResults(array $models): array

SmileCore\Database\Orm\Relations\HasMany
  getResults(): SmileCore\Database\Orm\Collection
  eagerResults(array $models): array

SmileCore\Database\Orm\Relations\HasOne
  getResults(): ?SmileCore\Database\Orm\Model
  eagerResults(array $models): array

SmileCore\Database\Pagination\Paginator
  __construct(array $items, int $total, int $perPage, int $currentPage): void
  items(): array
  total(): int
  perPage(): int
  currentPage(): int
  lastPage(): int
  hasPages(): bool
  hasPrevious(): bool
  hasNext(): bool
  previousPage(): int
  nextPage(): int
  from(): int
  to(): int
  isEmpty(): bool

SmileCore\Database\Query\Grammar
  select(string $table, array $columns, array $wheres, array $orders, ?int $limit, ?int $offset): array
  count(string $table, array $wheres): array
  insert(string $table, array $data): array
  update(string $table, array $data, array $wheres): array
  delete(string $table, array $wheres): array
  wrap(string $identifier): string
  compileWheres(array $wheres, array &$bindings): string

SmileCore\Database\Query\QueryBuilder
  __construct(SmileCore\Database\Connection\Connection $connection, string $table, SmileCore\Database\Query\Grammar $grammar = optional): void
  select(array|string $columns = optional): self
  where(string $column, mixed $operatorOrValue, mixed $value = optional): self
  orWhere(string $column, mixed $operatorOrValue, mixed $value = optional): self
  whereAny(array $conditions): self
  orWhereAny(array $conditions): self
  whereNull(string $column): self
  whereNotNull(string $column): self
  whereIn(string $column, array $values): self
  whereNotIn(string $column, array $values): self
  whereBetween(string $column, array $range): self
  orderBy(string $column, string $direction = optional): self
  limit(int $limit): self
  offset(int $offset): self
  get(): array
  first(): ?array
  value(string $column): mixed
  pluck(string $column): array
  count(): int
  exists(): bool
  paginate(int $perPage = optional, int $page = optional): SmileCore\Database\Pagination\Paginator
  insert(array $data): int
  insertGetId(array $data): int
  update(array $data): int
  delete(): int
  truncate(): void
  toSql(): array
  table(): string
  wheres(): array

SmileCore\Database\Schema\Blueprint
  __construct(string $table): void
  id(string $column = optional): self
  string(string $column, int $length = optional): SmileCore\Database\Schema\ColumnDefinition
  text(string $column): SmileCore\Database\Schema\ColumnDefinition
  integer(string $column): SmileCore\Database\Schema\ColumnDefinition
  bigInteger(string $column, bool $unsigned = optional): SmileCore\Database\Schema\ColumnDefinition
  boolean(string $column): SmileCore\Database\Schema\ColumnDefinition
  decimal(string $column, int $precision = optional, int $scale = optional): SmileCore\Database\Schema\ColumnDefinition
  date(string $column): SmileCore\Database\Schema\ColumnDefinition
  dateTime(string $column): SmileCore\Database\Schema\ColumnDefinition
  timestamp(string $column): SmileCore\Database\Schema\ColumnDefinition
  json(string $column): SmileCore\Database\Schema\ColumnDefinition
  enum(string $column, array $values): SmileCore\Database\Schema\ColumnDefinition
  foreignId(string $column): SmileCore\Database\Schema\ColumnDefinition
  foreign(string $column): SmileCore\Database\Schema\ForeignKeyDefinition
  timestamps(): void
  toSql(): string

SmileCore\Database\Schema\ColumnDefinition
  __construct(string $name, string $type): void
  nullable(bool $value = optional): self
  default(mixed $value): self
  unique(): self
  index(): self
  primary(): self
  autoIncrement(): self
  isUnique(): bool
  isIndex(): bool
  toSql(string $quotedName): string

SmileCore\Database\Schema\ForeignKeyDefinition
  __construct(string $column): void
  references(string $column = optional): self
  on(string $table): self
  onDelete(string $action): self
  toSql(): string
  static normalizeAction(string $action): string

SmileCore\Database\Schema\Schema
  __construct(SmileCore\Database\Connection\Connection $connection): void
  hasTable(string $table): bool
  create(string $table, Closure $callback): void
  drop(string $table): void
  dropIfExists(string $table): void
  tables(): array
  rowCount(string $table): int
  createIndex(string $table, array|string $columns, ?string $name = optional): bool

SmileCore\Database\Seeder\Seeder
  run(): void

SmileCore\Database\Seeder\SeederRunner
  __construct(Psr\Container\ContainerInterface $container): void
  run(string $class): void

SmileCore\Diagnostics\Check
  __construct(string $name, SmileCore\Diagnostics\DiagnosticStatus $status, string $detail): void
  toArray(): array

SmileCore\Diagnostics\DiagnosticStatus
  static cases(): array
  static from(string|int $value): static
  static tryFrom(string|int $value): ?static

SmileCore\Diagnostics\Doctor
  __construct(SmileCore\Foundation\Application $app): void
  run(): SmileCore\Diagnostics\Report

SmileCore\Diagnostics\Report
  __construct(array $checks): void
  checks(): array
  hasFailures(): bool
  hasWarnings(): bool
  count(SmileCore\Diagnostics\DiagnosticStatus $status): int
  toArray(): array

SmileCore\Env\Env
  __construct($reader = optional): void
  static load(string $file): void
  get(string $key, ?string $default = optional): ?string
  string(string $key, string $default = optional): string
  bool(string $key, bool $default = optional): bool
  int(string $key, int $default = optional): int
  required(string $key): string
  has(string $key): bool

SmileCore\Event\Event
  static useDispatcher(?SmileCore\Event\EventDispatcher $dispatcher): void
  static dispatcher(): SmileCore\Event\EventDispatcher
  static listen(string $event, mixed $listener): void
  static dispatch(object $event): object
  static forget(): void

SmileCore\Event\EventDispatcher
  __construct(?Psr\Container\ContainerInterface $container = optional): void
  listen(string $event, mixed $listener): void
  subscribe(SmileCore\Event\EventSubscriber|string $subscriber): void
  hasListeners(string $event): bool
  dispatch(object $event): object
  listenersFor(string $event): array

SmileCore\Event\EventServiceProvider
  register(): void
  boot(): void

SmileCore\Event\EventSubscriber
  subscribe(SmileCore\Event\EventDispatcher $dispatcher): void

SmileCore\Exception\ConfigurationException
  static withProblems(array $problems): self

SmileCore\Exception\Handler
  __construct(bool $debug = optional, ?string $logFile = optional): void
  register(): void
  render(Throwable $throwable): string
  report(Throwable $throwable, ?string $requestId = optional, ?string $clientIp = optional): void

SmileCore\Exception\SmileException

SmileCore\Foundation\Application
  __construct(string $basePath, ?SmileCore\Container\Container $container = optional, SmileCore\Env\Env $env = optional): void
  static create(string $basePath): self
  register(SmileCore\Foundation\ServiceProvider $provider): self
  boot(): self
  container(): SmileCore\Container\Container
  paths(): SmileCore\Foundation\Paths
  env(): SmileCore\Env\Env
  config(?string $key = optional, mixed $default = optional): mixed
  environment(): string
  isProduction(): bool
  debug(): bool
  version(): string
  booted(): bool
  basePath(string ...$segments = optional): string

SmileCore\Foundation\Paths
  static fromBasePath(string $basePath): self
  base(string ...$segments = optional): string
  config(string ...$segments = optional): string
  public(string ...$segments = optional): string
  resources(string ...$segments = optional): string
  storage(string ...$segments = optional): string
  database(string ...$segments = optional): string
  bootstrap(string ...$segments = optional): string
  cache(string ...$segments = optional): string
  logs(): string

SmileCore\Foundation\ServiceProvider
  __construct(SmileCore\Foundation\Application $app): void
  register(): void
  boot(): void

SmileCore\Foundation\Version
  static current(): string

SmileCore\Http\Cookie
  __construct(string $name, string $value, int $expires = optional, string $path = optional, string $domain = optional, bool $secure = optional, bool $httpOnly = optional, string $sameSite = optional): void
  toHeader(): string

SmileCore\Http\ExceptionRenderer
  __construct(bool $debug = optional, ?SmileCore\Exception\Handler $logger = optional): void
  render(Throwable $exception, Psr\Http\Message\ServerRequestInterface $request): Psr\Http\Message\ResponseInterface

SmileCore\Http\Exception\HttpException
  __construct(int $status, string $message, array $headers = optional, ?Throwable $previous = optional): void

SmileCore\Http\Exception\MethodNotAllowedHttpException
  __construct(array $allowedMethods): void

SmileCore\Http\Exception\NotFoundHttpException
  __construct(string $message = optional): void

SmileCore\Http\HttpServiceProvider
  register(): void
  boot(): void

SmileCore\Http\Kernel
  handle(Psr\Http\Message\ServerRequestInterface $request): Psr\Http\Message\ResponseInterface

SmileCore\Http\Middleware\HandleCors
  __construct(array $config = optional): void
  process(Psr\Http\Message\ServerRequestInterface $request, Psr\Http\Server\RequestHandlerInterface $handler): Psr\Http\Message\ResponseInterface

SmileCore\Http\Middleware\MiddlewareWithArgument
  withArgument(string $argument): self

SmileCore\Http\Middleware\RequestId
  process(Psr\Http\Message\ServerRequestInterface $request, Psr\Http\Server\RequestHandlerInterface $handler): Psr\Http\Message\ResponseInterface

SmileCore\Http\Middleware\RequestLog
  __construct(string $path): void
  process(Psr\Http\Message\ServerRequestInterface $request, Psr\Http\Server\RequestHandlerInterface $handler): Psr\Http\Message\ResponseInterface

SmileCore\Http\Middleware\RequestSizeLimit
  __construct(int $maxBytes = optional): void
  process(Psr\Http\Message\ServerRequestInterface $request, Psr\Http\Server\RequestHandlerInterface $handler): Psr\Http\Message\ResponseInterface

SmileCore\Http\Middleware\SecurityHeaders
  __construct(array $overrides = optional, array $csp = optional, array $hsts = optional): void
  process(Psr\Http\Message\ServerRequestInterface $request, Psr\Http\Server\RequestHandlerInterface $handler): Psr\Http\Message\ResponseInterface

SmileCore\Http\Middleware\StartSession
  __construct(SmileCore\Session\SessionManager $sessions): void
  process(Psr\Http\Message\ServerRequestInterface $request, Psr\Http\Server\RequestHandlerInterface $handler): Psr\Http\Message\ResponseInterface

SmileCore\Http\Middleware\ThrottleRequests
  __construct(SmileCore\Security\RateLimiter $limiter): void
  withArgument(string $argument): self
  process(Psr\Http\Message\ServerRequestInterface $request, Psr\Http\Server\RequestHandlerInterface $handler): Psr\Http\Message\ResponseInterface

SmileCore\Http\Middleware\TrustProxies
  __construct(array $trustedProxies = optional): void
  process(Psr\Http\Message\ServerRequestInterface $request, Psr\Http\Server\RequestHandlerInterface $handler): Psr\Http\Message\ResponseInterface

SmileCore\Http\ClientIp
  static from(Psr\Http\Message\ServerRequestInterface $request): string

SmileCore\Http\CloudflareRanges
  static fetch(?callable $download = optional): array
  static parse(string $body): array
  static text(array $ranges, ?string $updatedAt = optional): string
  static write(string $path, array $ranges, ?string $updatedAt = optional): void

SmileCore\Http\Middleware\VerifyCsrfToken
  __construct(SmileCore\Security\Csrf $csrf, array $except = optional): void
  process(Psr\Http\Message\ServerRequestInterface $request, Psr\Http\Server\RequestHandlerInterface $handler): Psr\Http\Message\ResponseInterface

SmileCore\Http\Response
  static html(string $body, int $status = optional, array $headers = optional): Psr\Http\Message\ResponseInterface
  static text(string $body, int $status = optional, array $headers = optional): Psr\Http\Message\ResponseInterface
  static json(mixed $data, int $status = optional, array $headers = optional): Psr\Http\Message\ResponseInterface
  static redirect(string $location, int $status = optional, array $headers = optional): Psr\Http\Message\ResponseInterface
  static noContent(int $status = optional): Psr\Http\Message\ResponseInterface
  static file(string $path, ?string $downloadName = optional, ?string $contentType = optional): Psr\Http\Message\ResponseInterface

SmileCore\Http\ResponseEmitter
  emit(Psr\Http\Message\ResponseInterface $response): void

SmileCore\Notification\ArrayMailer
  send(string $to, SmileCore\Notification\MailMessage $message): void
  messages(): array
  flush(): void

SmileCore\Notification\DatabaseChannel
  __construct(SmileCore\Notification\NotificationStore $store): void
  name(): string
  send(mixed $notifiable, SmileCore\Notification\Notification $notification): void

SmileCore\Notification\FcmChannel
  __construct(SmileCore\Notification\FcmSender $sender): void
  name(): string
  send(mixed $notifiable, SmileCore\Notification\Notification $notification): void

SmileCore\Notification\FcmSender
  send(array $message): int

SmileCore\Notification\GoogleFcmSender
  __construct(string $projectId, string $serviceAccountPath, int $timeoutSeconds = optional): void
  send(array $message): int

SmileCore\Notification\DatabaseNotificationStore
  __construct(SmileCore\Database\Connection\Connection $connection, string $table = optional): void
  create(mixed $notifiable, SmileCore\Notification\Notification $notification, array $data): string
  forNotifiable(mixed $notifiable, bool $unreadOnly = optional, int $limit = optional): array
  unreadCount(mixed $notifiable): int
  markAsRead(string $id, mixed $notifiable): bool
  markAllAsRead(mixed $notifiable): int

SmileCore\Notification\LogMailer
  __construct(string $path): void
  send(string $to, SmileCore\Notification\MailMessage $message): void

SmileCore\Notification\MailChannel
  __construct(SmileCore\Notification\Mailer $mailer): void
  name(): string
  send(mixed $notifiable, SmileCore\Notification\Notification $notification): void

SmileCore\Notification\MailMessage
  __construct(string $subject, array $lines = optional, ?string $actionText = optional, ?string $actionUrl = optional): void
  body(): string

SmileCore\Notification\Mailer
  send(string $to, SmileCore\Notification\MailMessage $message): void

SmileCore\Notification\NativeMailMailer
  __construct(string $from, string $fromName = optional): void
  send(string $to, SmileCore\Notification\MailMessage $message): void

SmileCore\Notification\Notification
  via(mixed $notifiable): array
  toArray(mixed $notifiable): array
  toMail(mixed $notifiable): SmileCore\Notification\MailMessage
  toWebhook(mixed $notifiable): array
  toWhatsApp(mixed $notifiable): string
  toFcm(mixed $notifiable): array
  type(): string

SmileCore\Notification\NotificationChannel
  name(): string
  send(mixed $notifiable, SmileCore\Notification\Notification $notification): void

SmileCore\Notification\NotificationManager
  __construct(array $channels, Psr\Container\ContainerInterface $container, SmileCore\Notification\Mailer $mailer, SmileCore\Notification\NotificationStore $store, SmileCore\Notification\WebhookSender $webhookSender, ?SmileCore\Notification\FcmSender $fcmSender = optional): void
  channel(string $name): SmileCore\Notification\NotificationChannel
  names(): array

SmileCore\Notification\NotificationServiceProvider
  register(): void

SmileCore\Notification\NotificationStore
  create(mixed $notifiable, SmileCore\Notification\Notification $notification, array $data): string

SmileCore\Notification\NotificationTarget
  static route(mixed $notifiable, string $channel): mixed
  static email(mixed $notifiable): string
  static identifier(mixed $notifiable): array

SmileCore\Notification\Notifier
  __construct(SmileCore\Notification\NotificationManager $channels): void
  send(mixed $notifiable, SmileCore\Notification\Notification $notification): array
  channel(string $name): SmileCore\Notification\NotificationChannel

SmileCore\Notification\StreamWebhookSender
  __construct(int $timeoutSeconds = optional, bool $allowPrivateHosts = optional): void
  post(string $url, string $body, array $headers): int

SmileCore\Notification\WebhookChannel
  __construct(SmileCore\Notification\WebhookSender $sender, string $secret = optional): void
  name(): string
  send(mixed $notifiable, SmileCore\Notification\Notification $notification): void

SmileCore\Notification\WebhookSender
  post(string $url, string $body, array $headers): int

SmileCore\Notification\WhatsAppChannel
  __construct(SmileCore\Notification\WebhookSender $sender, string $phoneNumberId, string $token, string $apiVersion = optional): void
  name(): string
  send(mixed $notifiable, SmileCore\Notification\Notification $notification): void

SmileCore\Queue\ArrayQueueDriver
  __construct(int $staleAfter = optional): void
  push(SmileCore\Queue\Job $job, string $queue, int $delaySeconds, int $maxAttempts, int $retryAfter): string
  reserve(string $queue): ?SmileCore\Queue\ReservedJob
  delete(SmileCore\Queue\ReservedJob $job): void
  release(SmileCore\Queue\ReservedJob $job, int $delaySeconds): void
  fail(SmileCore\Queue\ReservedJob $job, Throwable $error): void
  size(string $queue): int
  failed(int $limit = optional): array
  retryFailed(?int $id = optional): int
  flushFailed(): int

SmileCore\Queue\ConfigurableJob
  queueName(): string
  maxAttempts(): int
  retryAfter(): int

SmileCore\Queue\DatabaseQueueDriver
  __construct(SmileCore\Database\Connection\Connection $connection, string $table = optional, string $failedTable = optional, int $staleAfter = optional): void
  push(SmileCore\Queue\Job $job, string $queue, int $delaySeconds, int $maxAttempts, int $retryAfter): string
  reserve(string $queue): ?SmileCore\Queue\ReservedJob
  delete(SmileCore\Queue\ReservedJob $job): void
  release(SmileCore\Queue\ReservedJob $job, int $delaySeconds): void
  fail(SmileCore\Queue\ReservedJob $job, Throwable $error): void
  size(string $queue): int
  failed(int $limit = optional): array
  retryFailed(?int $id = optional): int
  flushFailed(): int

SmileCore\Queue\Job
  handle(): void

SmileCore\Queue\Queue
  static useManager(?SmileCore\Queue\QueueManager $manager): void
  static manager(): SmileCore\Queue\QueueManager
  static push(SmileCore\Queue\Job $job, ?string $queue = optional, int $delaySeconds = optional): string
  static forget(): void

SmileCore\Queue\QueueDriver
  push(SmileCore\Queue\Job $job, string $queue, int $delaySeconds, int $maxAttempts, int $retryAfter): string
  reserve(string $queue): ?SmileCore\Queue\ReservedJob
  delete(SmileCore\Queue\ReservedJob $job): void
  release(SmileCore\Queue\ReservedJob $job, int $delaySeconds): void
  fail(SmileCore\Queue\ReservedJob $job, Throwable $error): void
  size(string $queue): int
  failed(int $limit = optional): array
  retryFailed(?int $id = optional): int
  flushFailed(): int

SmileCore\Queue\QueueManager
  __construct(SmileCore\Queue\QueueDriver $driver, string $defaultQueue = optional, int $maxAttempts = optional, int $retryAfter = optional): void
  push(SmileCore\Queue\Job $job, ?string $queue = optional, int $delaySeconds = optional): string
  driver(): SmileCore\Queue\QueueDriver
  size(string $queue = optional): int
  failed(int $limit = optional): array
  retryFailed(?int $id = optional): int
  flushFailed(): int
  defaultQueue(): string

SmileCore\Queue\QueuePayload
  static encode(SmileCore\Queue\Job $job): string

SmileCore\Queue\QueueServiceProvider
  register(): void
  boot(): void

SmileCore\Queue\QueueableJob
  queueName(): string
  maxAttempts(): int
  retryAfter(): int

SmileCore\Queue\ReservedJob
  __construct(string $id, string $queue, string $payload, int $attempts, int $maxAttempts, int $retryAfter): void
  job(): SmileCore\Queue\Job
  shouldFail(): bool

SmileCore\Queue\SyncQueueDriver
  push(SmileCore\Queue\Job $job, string $queue, int $delaySeconds, int $maxAttempts, int $retryAfter): string
  reserve(string $queue): ?SmileCore\Queue\ReservedJob
  delete(SmileCore\Queue\ReservedJob $job): void
  release(SmileCore\Queue\ReservedJob $job, int $delaySeconds): void
  fail(SmileCore\Queue\ReservedJob $job, Throwable $error): void
  size(string $queue): int
  failed(int $limit = optional): array
  retryFailed(?int $id = optional): int
  flushFailed(): int

SmileCore\Queue\WorkSummary
  __construct(int $processed = optional, int $failed = optional, int $released = optional, bool $emptiedQueue = optional): void
  total(): int

SmileCore\Queue\Worker
  __construct(SmileCore\Queue\QueueManager $queue, ?Psr\Log\LoggerInterface $logger = optional): void
  runOnce(string $queue): SmileCore\Queue\WorkSummary
  drain(string $queue, int $maxJobs = optional, bool $stopWhenEmpty = optional, int $sleepMilliseconds = optional): SmileCore\Queue\WorkSummary

SmileCore\Routing\Route
  __construct(string $method, string $path, mixed $action, string $namePrefix = optional, array $middleware = optional): void
  name(string $name): self
  middleware(Psr\Http\Server\MiddlewareInterface|string ...$middleware = optional): self
  where(string $parameter, string $pattern): self
  getName(): ?string
  middlewareList(): array
  wheres(): array

SmileCore\Routing\RouteMatch
  __construct(SmileCore\Routing\Route $route, array $parameters = optional): void

SmileCore\Routing\Router
  get(string $path, mixed $action): SmileCore\Routing\Route
  post(string $path, mixed $action): SmileCore\Routing\Route
  put(string $path, mixed $action): SmileCore\Routing\Route
  patch(string $path, mixed $action): SmileCore\Routing\Route
  delete(string $path, mixed $action): SmileCore\Routing\Route
  group(array $attributes, Closure $routes): void
  name(string $name): SmileCore\Routing\Route
  add(string $method, string $path, mixed $action): SmileCore\Routing\Route
  routes(): array
  export(): array
  import(array $routes): void
  routeByName(string $name): SmileCore\Routing\Route
  dispatch(Psr\Http\Message\ServerRequestInterface $request): SmileCore\Routing\RouteMatch

SmileCore\Routing\UrlGenerator
  __construct(SmileCore\Routing\Router $router): void
  to(string $name, array $parameters = optional): string

SmileCore\Security\Csrf
  token(SmileCore\Session\Session $session): string
  validate(SmileCore\Session\Session $session, string $token): bool
  field(SmileCore\Session\Session $session): string

SmileCore\Security\RateLimiter
  __construct(SmileCore\Cache\Cache $cache, string $prefix = optional): void
  attempt(string $key, int $maxAttempts, int $decaySeconds): array
  hit(string $key, int $decaySeconds): int
  attempts(string $key): int
  tooManyAttempts(string $key, int $maxAttempts): bool
  availableIn(string $key): int
  clear(string $key): void

SmileCore\Session\ArraySessionStorage
  read(string $id): ?array
  write(string $id, array $data, int $expiresAt): void
  delete(string $id): void
  count(): int

SmileCore\Session\FileSessionStorage
  __construct(string $directory): void
  read(string $id): ?array
  write(string $id, array $data, int $expiresAt): void
  delete(string $id): void
  gc(int $now = optional): int

SmileCore\Session\Session
  __construct(string $id, array $data = optional, bool $isNew = optional): void
  id(): string
  isNew(): bool
  isDirty(): bool
  get(string $key, mixed $default = optional): mixed
  set(string $key, mixed $value): void
  has(string $key): bool
  remove(string $key): void
  all(): array
  regenerate(): void
  invalidate(): void
  static generateId(): string
  idIsValid(string $id): bool

SmileCore\Session\SessionManager
  __construct(SmileCore\Session\SessionStorage $storage, array $config = optional, int $gcEvery = optional): void
  start(Psr\Http\Message\ServerRequestInterface $request): SmileCore\Session\Session
  commit(SmileCore\Session\Session $session, Psr\Http\Message\ResponseInterface $response): Psr\Http\Message\ResponseInterface
  destroy(SmileCore\Session\Session $session): void
  cookieName(): string

SmileCore\Session\SessionStorage
  read(string $id): ?array
  write(string $id, array $data, int $expiresAt): void
  delete(string $id): void

SmileCore\Storage\Disk
  __construct(string $root, string $name = optional, ?string $urlPrefix = optional): void
  name(): string
  root(): string
  path(string $path): string
  put(string $path, string $contents): string
  read(string $path): ?string
  exists(string $path): bool
  delete(string $path): bool
  size(string $path): ?int
  url(string $path): ?string

SmileCore\Storage\Exception\InvalidPathException
  static forPath(string $path): self

SmileCore\Storage\Exception\InvalidUploadException
  static failed(): self
  static tooLarge(int $maxBytes): self
  static empty(): self
  static typeNotAllowed(): self
  static invalidImage(): self
  static imageProcessingUnavailable(): self
  static virusDetected(): self

SmileCore\Storage\S3Disk
  __construct(array $config, string $name = optional, ?string $urlPrefix = optional, ?Closure $transport = optional): void
  put(string $path, string $contents): string
  read(string $path): ?string
  exists(string $path): bool
  delete(string $path): bool
  size(string $path): ?int

SmileCore\Storage\StorageManager
  __construct(array $config, string $basePath): void
  disk(?string $name = optional): SmileCore\Storage\Disk
  defaultDisk(): string

SmileCore\Storage\StorageServiceProvider
  register(): void

SmileCore\Storage\StoredFile
  __construct(string $path, string $disk, string $mimeType, int $size, string $originalName): void
  url(SmileCore\Storage\StorageManager $storage): ?string
  toArray(): array

SmileCore\Storage\Upload
  __construct(SmileCore\Storage\StorageManager $storage, array $config = optional): void
  store(Psr\Http\Message\UploadedFileInterface $file, ?string $directory = optional, ?string $disk = optional): SmileCore\Storage\StoredFile

SmileCore\Schedule\CronExpression
  __construct(string $expression): void
  expression(): string
  matches(?int $timestamp = optional): bool

SmileCore\Support\Str
  static snake(string $value): string
  static plural(string $value): string
  static singular(string $value): string
  static tableName(string $class): string
  static classBasename(string $class): string
  static studly(string $value): string

SmileCore\Validation\FormRequest
  rules(): array
  messages(): array
  validator(array $data): SmileCore\Validation\Validator
  validate(array $data): array

SmileCore\Validation\ValidationException
  __construct(array $errors, string $message = optional): void
  static withErrors(array $errors, string $message = optional): self

SmileCore\Validation\Validator
  static make(array $data, array $rules, array $messages = optional, ?SmileCore\Database\Connection\Connection $connection = optional): self
  fails(): bool
  passes(): bool
  errors(): array
  validated(): array
  validate(): array

SmileCore\View\Engine
  __construct(string $path, ?SmileCore\Routing\UrlGenerator $urls = optional): void
  render(string $view, array $data = optional): string
  exists(string $view): bool
  resolve(string $view): string
  urls(): ?SmileCore\Routing\UrlGenerator

SmileCore\View\Exception\ViewException
  static notFound(string $view, string $path): self
  static invalidName(string $view): self
  static unsupportedValue(string $helper, string $type): self

SmileCore\View\View
  __construct(SmileCore\View\Engine $engine, array $data = optional): void
  render(string $view, array $data = optional): string
  layout(string $view): void
  start(string $name): void
  stop(): void
  section(string $name, string $default = optional): string
  e(mixed $value): string
  raw(string $value): string
  attr(array $attributes): string
  route(string $name, array $parameters = optional): string
  asset(string $path): string
  component(string $view, array $data = optional): string

SmileCore\Theme\ThemeManager
  __construct(string $basePath): void
  root(): string
  installed(): array
  current(): ?string
  activate(string $name): void
  bundled(string $name): ?string
  install(string $name, string $sourcePath, bool $force = optional): array
  remove(string $name, bool $force = optional): array
  customize(string $name, array $overrides): string
  resetCustomization(string $name): bool
  metadata(string $name): array
  templates(string $name): array

#### `smilecore/landing-studio`

SmileCore\LandingStudio\BuildResult
  __construct(string $output, int $pages, array $files, array $notes = optional): void

SmileCore\LandingStudio\Builder
  __construct(SmileCore\LandingStudio\LandingProject $project): void
  build(SmileCore\LandingStudio\SiteDocument $site, string $output, string $baseUrl = optional, bool $force = optional): SmileCore\LandingStudio\BuildResult

SmileCore\LandingStudio\ConflictException

SmileCore\LandingStudio\EditorServer
  __construct(SmileCore\LandingStudio\LandingProject $project, string $token): void
  static routerPath(): string
  handle(string $method, string $uri, string $body, array $headers = optional): array

SmileCore\LandingStudio\LandingProject
  __construct(string $root): void
  directory(): string
  sitePath(): string
  buildPath(): string
  releasesPath(): string
  currentPath(): string
  defaultPublishPath(): string
  exists(): bool
  site(): SmileCore\LandingStudio\SiteDocument
  absolute(string $path): string
  assertSafeOutput(string $path): void

SmileCore\LandingStudio\PreviewServer
  __construct(SmileCore\LandingStudio\LandingProject $project, string $host = optional, int $port = optional, bool $editor = optional, string $token = optional): void
  static generateToken(): string
  isEditor(): bool
  url(): string
  docRoot(): string
  router(): ?string
  command(): array
  environment(): array
  run(): int

SmileCore\LandingStudio\Publisher
  __construct(SmileCore\LandingStudio\LandingProject $project): void
  publish(SmileCore\LandingStudio\SiteDocument $site, string $output, string $message = optional, string $baseUrl = optional, bool $force = optional): array
  export(SmileCore\LandingStudio\SiteDocument $site, string $output, string $baseUrl = optional, bool $force = optional): int
  versions(int $limit = optional): array
  rollback(string $id, string $output = optional): array
  current(): ?array

SmileCore\LandingStudio\SectionLibrary
  static definitions(): array
  static types(): array
  static make(string $type, ?string $variant = optional, array $content = optional): array
  static normalize(array $section): array
  static definition(string $type): array
  static variant(string $type, ?string $variant): string
  static id(): string

SmileCore\LandingStudio\SectionRenderer
  static render(array $section, string $baseUrl = optional): string
  static url(string $url): string

SmileCore\LandingStudio\SiteDocument
  static fromArray(array $data, string $path = optional): self
  static load(string $path): self
  static create(string $name, string $template = optional, string $baseUrl = optional): self
  save(): void
  replaceWith(array $data): self
  name(): string
  slug(): string
  baseUrl(): string
  theme(): array
  pages(): array
  page(string $slug): ?array
  hasPage(string $slug): bool
  withPage(array $page): self
  static slugify(string $value): string
  static pageFileName(string $slug): string
  static pageUrl(string $baseUrl, string $slug): string

SmileCore\LandingStudio\Templates
  static names(): array
  static resolve(string $template): string
  static pages(string $template, string $siteName): array

#### `smilecore/theme-aurora`

SmileCore\Theme\Aurora\Aurora
  static from(?string $packagePath = optional): self
  packagePath(): string
  distPath(string ...$segments = optional): string
  manifest(): array
  version(): string
  files(): array
  tokens(): array
  verify(): array
  publish(string $publicPath, string $target = optional): array
  stylesheets(string $baseUrl = optional, bool $tokensOnly = optional): string
  script(string $baseUrl = optional): string
  template(string $name): string

SmileCore\Theme\Aurora\Exception\ThemeException

#### `smilecore/ui-generator`

SmileCore\UiGenerator\Stubs
  __construct(string $path): void
  static default(): self
  render(string $name, array $replacements = optional): string

SmileCore\UiGenerator\UiGenerator
  __construct(string $basePath, ?SmileCore\UiGenerator\Stubs $stubs = optional): void
  admin(string $title = optional, string $theme = optional, string $auroraPath = optional): SmileCore\Smile\GenerationPlan
  dashboard(string $title = optional): SmileCore\Smile\GenerationPlan
  crud(SmileCore\Smile\FieldSet $fields, ?SmileCore\Smile\GenerationPlan $plan = optional): SmileCore\Smile\GenerationPlan


### 2c. Config key dan default publik

Key berikut dibaca dari `config/*.php` aplikasi. Kolom default adalah nilai yang dikirim
file bawaan: `packages/appskeleton/config/<section>.php` untuk key non-auth dan
`packages/auth/stubs/config.php` (hasil `auth:install`) untuk `auth.*`. Nilai `env(...)`
dihitung tanpa environment eksternal. `array` berarti default berupa array asosiatif yang
isinya tidak dibekukan; nama `Kelas::KONSTANTA` diresolusi sebagai konstanta PHP.
Key bersarang `auth.*` dibaca dari array `auth`, bukan dari key datar terpisah.

| Key | Default |
|---|---|
| `app.name` | `"SmileCore App"` |
| `app.env` | `"production"` |
| `app.debug` | `false` |
| `app.key` | `""` |
| `app.url` | `"http://127.0.0.1:8000"` |
| `api` | `array` |
| `api.middleware` | `["throttle"]` |
| `api.openapi.version` | `SmileCore\Foundation\Version::CURRENT` |
| `api.versions` | `array` |
| `audit` | `array` |
| `auth` | `array` |
| `auth.model` | `"App\\Models\\User"` |
| `auth.registration` | `false` |
| `auth.login.max_attempts` | `5` |
| `auth.login.decay_minutes` | `15` |
| `auth.login.account_max_attempts` | `20` |
| `auth.password.min_length` | `10` |
| `auth.reset.expires_minutes` | `60` |
| `auth.verification.enabled` | `false` |
| `auth.verification.expires_minutes` | `60` |
| `auth.remember.enabled` | `true` |
| `auth.remember.lifetime_days` | `30` |
| `auth.remember.cookie` | `"smile_remember"` |
| `auth.two_factor.enabled` | `false` |
| `auth.two_factor.issuer` | `"SmileCore"` |
| `auth.two_factor.window` | `1` |
| `auth.two_factor.recovery_codes` | `10` |
| `auth.two_factor.pending_minutes` | `5` |
| `auth.two_factor.require_system_roles` | `true` |
| `auth.sessions.retention_days` | `30` |
| `auth.login_history.retention_days` | `90` |
| `auth.oauth.enabled` | `false` |
| `auth.oauth.providers` | `array` |
| `auth.tokens.table` | `"api_tokens"` |
| `auth.tokens.touch_interval` | `60` |
| `auth.tokens.rate_limit` | `120` |
| `auth.tokens.rate_limit_window` | `1` |
| `auth.redirects.login` | `"/login"` |
| `auth.redirects.home` | `"/"` |
| `cache` | `array` |
| `database.default` | `"mysql"` |
| `database.connections` | `array` |
| `database.connections.mysql.driver` | `"mysql"` |
| `database.connections.mysql.host` | `"127.0.0.1"` |
| `database.connections.mysql.port` | `3306` |
| `database.connections.mysql.database` | `"smilecore"` |
| `database.connections.mysql.username` | `"root"` |
| `database.connections.mysql.password` | `""` |
| `database.connections.mysql.charset` | `"utf8mb4"` |
| `event.listeners` | `[]` |
| `event.subscribers` | `[]` |
| `http.middleware` | `SmileCore\Http\HttpServiceProvider::DEFAULT_MIDDLEWARE` |
| `http.routes` | `["routes/web.php"]` |
| `http.trusted_proxies` | `[]` |
| `notification.channels` | `array` |
| `notification.channels.mail.transport` | `"log"` |
| `notification.channels.mail.path` | `"storage/logs/mail.log"` |
| `notification.channels.mail.from` | `"no-reply@localhost"` |
| `notification.channels.mail.from_name` | `"SmileCore"` |
| `notification.channels.database.driver` | `"database"` |
| `notification.channels.database.table` | `"notifications"` |
| `notification.channels.webhook.driver` | `"webhook"` |
| `notification.channels.webhook.timeout` | `5` |
| `notification.channels.webhook.secret` | `""` |
| `notification.channels.webhook.allow_private` | `false` |
| `notification.channels.fcm.driver` | `"fcm"` |
| `notification.channels.fcm.project_id` | `""` |
| `notification.channels.fcm.service_account` | `""` |
| `notification.channels.fcm.timeout` | `10` |
| `notification.channels.whatsapp.driver` | `"whatsapp"` |
| `notification.channels.whatsapp.phone_number_id` | `""` |
| `notification.channels.whatsapp.token` | `""` |
| `notification.channels.whatsapp.api_version` | `"v20.0"` |
| `queue` | `array` |
| `queue.default` | `"sync"` |
| `queue.default_queue` | `"default"` |
| `queue.max_attempts` | `3` |
| `queue.retry_after` | `60` |
| `queue.connections.sync.driver` | `"sync"` |
| `queue.connections.array.driver` | `"array"` |
| `queue.connections.database.driver` | `"database"` |
| `queue.connections.database.table` | `"jobs"` |
| `queue.connections.database.failed_table` | `"failed_jobs"` |
| `queue.connections.database.stale_after` | `300` |
| `schedule` | `array` |
| `schedule.tasks` | `[]` |
| `security.cors` | `array` |
| `security.cors.enabled` | `false` |
| `security.cors.credentials` | `false` |
| `security.csp` | `array` |
| `security.csp.enabled` | `true` |
| `security.csp.report_only` | `false` |
| `security.csrf_except` | `[]` |
| `security.headers` | `[]` |
| `security.hsts` | `array` |
| `security.hsts.enabled` | `true` |
| `security.hsts.max_age` | `31536000` |
| `security.hsts.include_subdomains` | `true` |
| `security.hsts.preload` | `false` |
| `security.max_body_bytes` | `10485760` |
| `session` | `array` |
| `session.driver` | `"file"` |
| `session.lifetime` | `120` |
| `storage` | `array` |
| `storage.uploads` | `array` |

### 2d. Argumen dan opsi command

Tabel ini dibandingkan dengan definisi Symfony Console setiap command. `?` menandai
argumen opsional. Opsi global (`--help`, `--quiet`, `-v/-vv/-vvv`, `--ansi`, `--no-ansi`,
`--no-interaction`) tidak diulang; `completion`, `help`, `list`, dan `_complete` adalah
command bawaan Symfony. Kolom Exit mendaftar nilai `SmileCore\Cli\Support\ExitCode` yang
dikembalikan langsung oleh kelas command (termasuk parent non-Symfony-nya); kode dari
exception handler global tidak termasuk, dan command yang berjalan terus (mis. `serve`,
`landing:preview`) hanya mencantumkan kode sebelum server mulai. Arti setiap kode ada di
`docs/cli.md`.

| Command | Argumen | Opsi | Exit |
|---|---|---|---|
| `api:docs` | — | `--output`, `--api-version`, `--check` | `0`, `1`, `2`, `3` |
| `api:token` | `email` | `--name`, `--abilities`, `--days` | `0`, `1`, `2`, `3`, `4` |
| `api:token:list` | `email` | `--json` | `0`, `1`, `2`, `3`, `4` |
| `api:token:revoke` | `email`, `id` | — | `0`, `1`, `2`, `3`, `4` |
| `auth:install` | — | `--preset`, `--features`, `--ui` | `0`, `2`, `3` |
| `bake` | `type?`, `name?`, `related?`, `relatedName?` | `--from-db`, `--api`, `--ui`, `--table`, `--foreign-key`, `--dry-run`, `--force` | `0`, `1`, `2`, `3`, `4`, `6`, `7`, `8`, `130` |
| `benchmark` | — | `--iterations` | `0`, `2`, `3` |
| `cache:clear` | — | — | `0`, `1`, `3` |
| `config:cache` | — | — | `0`, `3` |
| `config:clear` | — | — | `0`, `1`, `3` |
| `db:backup` | — | `--output`, `--mysqldump`, `--force`, `--keep` | `0`, `1`, `2`, `3`, `4`, `7`, `8` |
| `db:seed` | — | `--class` | `0`, `3`, `4` |
| `db:show` | — | `--json` | `0`, `3`, `4` |
| `doctor` | — | `--json` | `0`, `3`, `8` |
| `landing:build` | — | `--output`, `--base-url`, `--force` | `0`, `2`, `3`, `5`, `6` |
| `landing:export` | — | `--output`, `--base-url`, `--force` | `0`, `2`, `3`, `5`, `6`, `7` |
| `landing:preview` | — | `--port`, `--host`, `--edit` | `2`, `3`, `5`, `6` |
| `landing:publish` | — | `--output`, `--message`, `--base-url`, `--force` | `0`, `2`, `3`, `5`, `6`, `7` |
| `landing:rollback` | `id` | `--output` | `0`, `2`, `3`, `6` |
| `landing:versions` | — | `--limit` | `0`, `2`, `3` |
| `log:rotate` | — | `--days`, `--max-bytes`, `--keep`, `--dry-run` | `0`, `1`, `2`, `3` |
| `mail:test` | `email` | — | `0`, `1`, `2`, `3`, `8` |
| `make:admin` | — | `--title`, `--theme`, `--aurora-path`, `--dry-run`, `--force` | `0`, `2`, `3`, `7`, `8` |
| `make:controller` | `name` | — | `0`, `1`, `2`, `3`, `7` |
| `make:dashboard` | — | `--title`, `--dry-run`, `--force` | `0`, `3`, `7`, `8` |
| `make:factory` | `name` | — | `0`, `1`, `2`, `3`, `7` |
| `make:job` | `name` | — | `0`, `1`, `2`, `3`, `7` |
| `make:landing` | `name` | `--template`, `--base-url`, `--force` | `0`, `2`, `3`, `5`, `7` |
| `make:middleware` | `name` | — | `0`, `1`, `2`, `3`, `7` |
| `make:migration` | `name` | `--create` | `0`, `1`, `2`, `3`, `7` |
| `make:model` | `name` | — | `0`, `1`, `2`, `3`, `7` |
| `make:page` | `title` | `--slug`, `--section`, `--nav` | `0`, `2`, `3`, `5`, `6`, `7` |
| `make:permission` | `name` | — | `0`, `2`, `3`, `4` |
| `make:request` | `name` | — | `0`, `1`, `2`, `3`, `7` |
| `make:role` | `name` | `--label`, `--system` | `0`, `2`, `3`, `4` |
| `make:seeder` | `name` | — | `0`, `1`, `2`, `3`, `7` |
| `make:service` | `name` | — | `0`, `1`, `2`, `3`, `7` |
| `migrate` | — | `--force` | `0`, `3`, `4` |
| `migrate:rollback` | — | `--step`, `--force` | `0`, `2`, `3`, `4` |
| `migrate:status` | — | `--json` | `0`, `3`, `4` |
| `new` | `name` | `--path`, `--no-install` | `0`, `2`, `7`, `8` |
| `proxy:cloudflare` | — | `--write`, `--file` | `0`, `1`, `3` |
| `queue:failed` | — | `--json`, `--limit` | `0`, `2`, `3`, `4` |
| `queue:retry` | `id?` | `--all` | `0`, `2`, `3`, `4`, `6` |
| `queue:work` | — | `--queue`, `--max-jobs`, `--once` | `0`, `1`, `2`, `3`, `4` |
| `role:assign` | `role`, `email` | `--revoke`, `--force` | `0`, `2`, `3`, `4`, `5`, `6` |
| `role:grant` | `role`, `permission` | `--revoke` | `0`, `3`, `4`, `6` |
| `route:cache` | — | — | `0`, `1`, `3` |
| `route:clear` | — | — | `0`, `1`, `3` |
| `route:list` | — | `--json` | `0`, `3` |
| `schedule:run` | — | `--force`, `--dry-run`, `--task` | `0`, `1`, `2`, `3` |
| `storage:link` | — | `--force` | `0`, `1`, `3`, `7` |
| `theme:current` | — | — | `0`, `3` |
| `theme:customize` | `name?` | `--accent`, `--radius`, `--font`, `--reset` | `0`, `1`, `3`, `6` |
| `theme:install` | `name` | `--path`, `--force` | `0`, `1`, `3`, `6` |
| `theme:list` | — | — | `0`, `3` |
| `theme:preview` | `name?` | — | `0`, `3`, `6` |
| `theme:remove` | `name` | `--force` | `0`, `3`, `6`, `8` |
| `theme:update` | `name` | `--path`, `--force` | `0`, `1`, `3`, `6` |
| `theme:use` | `name` | — | `0`, `3`, `6` |
| `serve` | — | `--host`, `--port` | `1`, `2`, `3` |
| `two-factor:reset` | `email` | — | `0`, `1`, `2`, `3`, `4` |
| `user:roles` | `email` | `--json` | `0`, `2`, `3`, `4`, `6` |
| `version` | — | `--json` | `0` |

### 2e. Skema tabel auth

Tabel dan kolom yang dibuat `packages/auth/stubs/migration.php`. Kolom, tipe, panjang,
index, unique, default, dan nullable dibekukan; test membandingkan semuanya dengan stub.
Modifier ditulis dengan urutan kanonik `nullable`, `unique`, `index`, `default`.
`id` adalah primary key auto-increment, `dateTime` adalah `DATETIME`, dan `timestamps`
menghasilkan `created_at` + `updated_at`.

| Tabel | Kolom |
|---|---|
| `users` | `id (id)`, `name (string 120)`, `email (string 190, unique)`, `password (string 255)`, `email_verified_at (dateTime, nullable)`, `status (string 20, index, default active)`, `created_at (dateTime)`, `updated_at (dateTime)` |
| `password_reset_tokens` | `id (id)`, `email (string 190, index)`, `token_hash (string 64, index)`, `expires_at (dateTime)`, `used_at (dateTime, nullable)`, `created_at (dateTime)`, `updated_at (dateTime)` |
| `api_tokens` | `id (id)`, `user_id (bigInteger, index)`, `name (string 120, default api)`, `token_hash (string 64, unique)`, `abilities (text)`, `last_used_at (dateTime, nullable)`, `expires_at (dateTime, nullable, index)`, `created_at (dateTime)`, `updated_at (dateTime)` |
| `login_attempts` | `id (id)`, `email (string 190)`, `ip (string 45, index)`, `success (boolean, default false)`, `created_at (dateTime)`, `updated_at (dateTime)` |
| `login_histories` | `id (id)`, `user_id (bigInteger, nullable, index)`, `email (string 190, index)`, `ip (string 45, nullable)`, `user_agent (string 255, nullable)`, `success (boolean, default false)`, `created_at (dateTime, index)`, `updated_at (dateTime, nullable)` |
| `social_accounts` | `id (id)`, `user_id (bigInteger, index)`, `provider (string 30)`, `provider_uid (string 220, unique)`, `provider_user_id (string 190)`, `email (string 190, nullable)`, `name (string 120, nullable)`, `created_at (dateTime)`, `updated_at (dateTime)` |
| `remember_tokens` | `id (id)`, `selector (string 32, unique)`, `validator_hash (string 64)`, `user_id (bigInteger, index)`, `password_hash (string 255)`, `expires_at (dateTime, index)`, `created_at (dateTime)`, `updated_at (dateTime)` |
| `two_factor_authentications` | `id (id)`, `user_id (bigInteger, index)`, `secret (string 255)`, `confirmed_at (dateTime, nullable)`, `recovery_codes (text, nullable)`, `last_used_step (bigInteger, nullable)`, `created_at (dateTime)`, `updated_at (dateTime)` |
| `auth_sessions` | `id (id)`, `session_hash (string 64, unique)`, `user_id (bigInteger, index)`, `ip (string 45, nullable)`, `user_agent (string 255, nullable)`, `created_at (dateTime)`, `updated_at (dateTime)` |
| `roles` | `id (id)`, `name (string 80, unique)`, `label (string 120)`, `is_system (boolean, default false)`, `created_at (dateTime)`, `updated_at (dateTime)` |
| `permissions` | `id (id)`, `name (string 120, unique)`, `group (string 80, index, default general)`, `created_at (dateTime)`, `updated_at (dateTime)` |
| `role_permission` | `id (id)`, `role_id (integer, index)`, `permission_id (integer, index)`, `created_at (dateTime)`, `updated_at (dateTime)` |
| `user_role` | `id (id)`, `user_id (integer, index)`, `role_id (integer, index)`, `created_at (dateTime)`, `updated_at (dateTime)` |

Indeks tambahan `login_attempts` dibuat lewat `Schema::createIndex()` di migration yang sama:
`(email, ip, success, created_at)` untuk hitungan throttle dan `(created_at)` untuk
pemangkasan. Kolom `email` tidak lagi punya indeks tunggal karena sudah menjadi kolom paling
kiri indeks komposit. Instalasi lama mendapat satu migration `*_add_auth_indexes.php` dari
`php smile auth:install`; isinya idempoten sehingga aman dijalankan berulang.

### 2f. File stub dan placeholder

Setiap file di `packages/*/stubs/` adalah API publik pada level nama file, nama
placeholder, dan path output. Placeholder baru bersifat MINOR; mengganti nama placeholder
atau path output bersifat MAJOR. Path output memakai pola `{Model}`, `{Class}`, `{table}`,
`{name}`, dan `{timestamp}`; bentuk akhir file dijaga test generator.

| Stub | Placeholder | Path output |
|---|---|---|
| `packages/auth/stubs/config.php` | `REGISTRATION` | `config/auth.php` |
| `packages/auth/stubs/migration-indexes.php` | — | `database/migrations/{timestamp}_add_auth_indexes.php` |
| `packages/auth/stubs/migration-login-history.php` | — | `database/migrations/{timestamp}_add_auth_login_history.php` |
| `packages/auth/stubs/migration-oauth.php` | — | `database/migrations/{timestamp}_add_auth_oauth.php` |
| `packages/auth/stubs/migration-two-factor.php` | — | `database/migrations/{timestamp}_add_auth_two_factor.php` |
| `packages/auth/stubs/migration.php` | — | `database/migrations/{timestamp}_create_auth_tables.php` |
| `packages/auth/stubs/migration-sessions.php` | — | `database/migrations/{timestamp}_add_auth_sessions.php` |
| `packages/auth/stubs/model.php` | — | `app/Models/User.php` |
| `packages/auth/stubs/routes.php` | — | `routes/auth.php` |
| `packages/auth/stubs/ui/app-css.stub` | — | `resources/js/auth/src/app.css` |
| `packages/auth/stubs/ui/app.stub` | — | `resources/js/auth/src/App.svelte` |
| `packages/auth/stubs/ui/index.stub` | — | `resources/js/auth/index.html` |
| `packages/auth/stubs/ui/main.stub` | — | `resources/js/auth/src/main.ts` |
| `packages/auth/stubs/ui/package.stub` | — | `resources/js/auth/package.json` |
| `packages/auth/stubs/ui/vite-config.stub` | — | `resources/js/auth/vite.config.ts` |
| `packages/auth/stubs/views/auth/forgot.php` | — | `resources/views/auth/forgot.php` |
| `packages/auth/stubs/views/auth/layout.php` | — | `resources/views/auth/layout.php` |
| `packages/auth/stubs/views/auth/login.php` | — | `resources/views/auth/login.php` |
| `packages/auth/stubs/views/auth/login-history.php` | — | `resources/views/auth/login-history.php` |
| `packages/auth/stubs/views/auth/password.php` | — | `resources/views/auth/password.php` |
| `packages/auth/stubs/views/auth/profile.php` | — | `resources/views/auth/profile.php` |
| `packages/auth/stubs/views/auth/svelte.php` | — | `resources/views/auth/svelte.php` |
| `packages/auth/stubs/views/auth/register.php` | — | `resources/views/auth/register.php` |
| `packages/auth/stubs/views/auth/sessions.php` | — | `resources/views/auth/sessions.php` |
| `packages/auth/stubs/views/auth/reset.php` | — | `resources/views/auth/reset.php` |
| `packages/auth/stubs/views/auth/two-factor.php` | — | `resources/views/auth/two-factor.php` |
| `packages/auth/stubs/views/auth/two-factor-challenge.php` | — | `resources/views/auth/two-factor-challenge.php` |
| `packages/auth/stubs/views/auth/two-factor-enroll.php` | — | `resources/views/auth/two-factor-enroll.php` |
| `packages/smile/stubs/api-controller.stub` | `MODEL` | `app/Http/Api/V1/{Model}Controller.php` |
| `packages/smile/stubs/api-resource.stub` | `LABEL`, `MODEL`, `RESOURCE_FIELDS` | `app/Http/Api/V1/{Model}Resource.php` |
| `packages/smile/stubs/controller-simple.stub` | `CLASS`, `LABEL` | `app/Controllers/{Class}.php` |
| `packages/smile/stubs/controller.stub` | `MODEL`, `ROUTE`, `VIEW` | `app/Controllers/{Model}Controller.php` |
| `packages/smile/stubs/factory.stub` | `FACTORY_FIELDS`, `MODEL` | `database/factories/{Model}Factory.php` |
| `packages/smile/stubs/layout.stub` | — | `resources/views/layouts/app.php` |
| `packages/smile/stubs/migration.stub` | `MIGRATION_BODY`, `TABLE`, `TIMESTAMPS` | `database/migrations/{timestamp}_{name}.php` atau `{timestamp}_create_{table}_table.php` |
| `packages/smile/stubs/model.stub` | `CASTS`, `FILLABLE`, `MODEL`, `TABLE` | `app/Models/{Model}.php` |
| `packages/smile/stubs/service.stub` | `DEFAULT_SORT`, `FILTER_QUERY`, `LABEL`, `MODEL`, `NULLABLE`, `RULES`, `SEARCH_QUERY`, `SORTABLE` | `app/Services/{Model}Service.php` |
| `packages/smile/stubs/validation-exception.stub` | — | `app/Exceptions/ValidationException.php` |
| `packages/smile/stubs/view-create.stub` | `LABEL`, `ROUTE_NAME`, `VIEW` | `resources/views/{table}/create.php` |
| `packages/smile/stubs/view-edit.stub` | `LABEL`, `ROUTE_NAME`, `VIEW` | `resources/views/{table}/edit.php` |
| `packages/smile/stubs/view-form.stub` | `FORM_FIELDS` | `resources/views/{table}/_form.php` |
| `packages/smile/stubs/view-index.stub` | `COLUMN_HEADERS`, `DEFAULT_SORT`, `FILTER_INPUTS`, `LABEL`, `LABEL_PLURAL`, `ROUTE_NAME`, `ROW_CELLS`, `SEARCH_LABEL` | `resources/views/{table}/index.php` |
| `packages/smile/stubs/view-show.stub` | `LABEL`, `ROUTE_NAME`, `SHOW_FIELDS` | `resources/views/{table}/show.php` |
| `packages/cli/stubs/controller.stub` | `CLASS`, `LABEL` | `app/Controllers/{Class}.php` |
| `packages/cli/stubs/factory.stub` | `CLASS` | `database/factories/{Class}.php` |
| `packages/cli/stubs/job.stub` | `CLASS` | `app/Jobs/{Class}.php` |
| `packages/cli/stubs/middleware.stub` | `CLASS` | `app/Middleware/{Class}.php` |
| `packages/cli/stubs/migration.create.stub` | `TABLE` | `database/migrations/{timestamp}_{name}.php` |
| `packages/cli/stubs/migration.stub` | — | `database/migrations/{timestamp}_{name}.php` |
| `packages/cli/stubs/model.stub` | `CLASS`, `TABLE` | `app/Models/{Class}.php` |
| `packages/cli/stubs/request.stub` | `CLASS`, `LABEL` | `app/Requests/{Class}.php` |
| `packages/cli/stubs/seeder.stub` | `CLASS` | `database/seeders/{Class}.php` |
| `packages/cli/stubs/service.stub` | `CLASS`, `LABEL` | `app/Services/{Class}.php` |
| `packages/ui-generator/stubs/admin/api.stub` | — | `resources/js/admin/src/api.ts` |
| `packages/ui-generator/stubs/admin/app-css.stub` | — | `resources/js/admin/src/app.css` |
| `packages/ui-generator/stubs/admin/app.stub` | — | `resources/js/admin/src/App.svelte` |
| `packages/ui-generator/stubs/admin/bootstrap.stub` | — | `resources/js/admin/src/bootstrap.ts` |
| `packages/ui-generator/stubs/admin/controller.stub` | `THEME`, `TITLE` | `app/Controllers/AdminController.php` |
| `packages/ui-generator/stubs/admin/dashboard-config.stub` | `TITLE` | `config/dashboard.php` |
| `packages/ui-generator/stubs/admin/dashboard-controller.stub` | — | `app/Http/Api/V1/DashboardController.php` |
| `packages/ui-generator/stubs/admin/gitignore.stub` | — | `resources/js/admin/.gitignore` |
| `packages/ui-generator/stubs/admin/index.stub` | `TITLE` | `resources/js/admin/index.html` |
| `packages/ui-generator/stubs/admin/main.stub` | `THEME` | `resources/js/admin/src/main.ts` |
| `packages/ui-generator/stubs/admin/navigation.stub` | — | `resources/js/admin/src/navigation.ts` |
| `packages/ui-generator/stubs/admin/package.stub` | `AURORA_PATH`, `PACKAGE_NAME` | `resources/js/admin/package.json` |
| `packages/ui-generator/stubs/admin/pages/dashboard.stub` | — | `resources/js/admin/src/pages/Dashboard.svelte` |
| `packages/ui-generator/stubs/admin/pages/not-found.stub` | — | `resources/js/admin/src/pages/NotFound.svelte` |
| `packages/ui-generator/stubs/admin/pages/notifications.stub` | — | `resources/js/admin/src/pages/Notifications.svelte` |
| `packages/ui-generator/stubs/admin/pages/profile.stub` | — | `resources/js/admin/src/pages/Profile.svelte` |
| `packages/ui-generator/stubs/admin/pages/settings.stub` | — | `resources/js/admin/src/pages/Settings.svelte` |
| `packages/ui-generator/stubs/admin/readme.stub` | — | `resources/js/admin/README.md` |
| `packages/ui-generator/stubs/admin/routes.stub` | — | `routes/admin.php` |
| `packages/ui-generator/stubs/admin/routing.stub` | — | `resources/js/admin/src/routing.ts` |
| `packages/ui-generator/stubs/admin/tsconfig.stub` | `ASSET_BASE` | `resources/js/admin/tsconfig.json` |
| `packages/ui-generator/stubs/admin/view.stub` | `JS_DIR` | `resources/views/admin.php` |
| `packages/ui-generator/stubs/admin/vite-config.stub` | `ASSET_BASE` | `resources/js/admin/vite.config.ts` |
| `packages/ui-generator/stubs/crud/detail.stub` | `DETAIL_ROWS`, `LABEL`, `ROUTE`, `TABLE` | `resources/js/admin/src/pages/{Model}Detail.svelte` |
| `packages/ui-generator/stubs/crud/form.stub` | `AURORA_EXTRA_IMPORTS`, `EXTRA_IMPORTS`, `FORM_ASSIGN`, `FORM_FIELDS`, `FORM_STATE`, `HELPERS`, `LABEL`, `LOAD_OPTIONS`, `PRIMARY`, `RELATION_ALERT`, `ROUTE`, `SUBMIT_BODY`, `TABLE`, `UPLOADING_OR` | `resources/js/admin/src/pages/{Model}Form.svelte` |
| `packages/ui-generator/stubs/crud/list.stub` | `COLUMNS`, `LABEL`, `LABEL_PLURAL`, `PRIMARY`, `ROUTE`, `TABLE` | `resources/js/admin/src/pages/{Model}List.svelte` |
| `packages/ui-generator/stubs/crud/navigation.stub` | `LABEL_PLURAL`, `ROUTE`, `TABLE` | `resources/js/admin/src/navigation/{table}.ts` |
| `packages/ui-generator/stubs/crud/options-controller.stub` | `LABEL_PLURAL`, `MODEL`, `RELATIONS` | `app/Http/Api/V1/{Model}OptionsController.php` |
| `packages/ui-generator/stubs/crud/route-file.stub` | `LABEL_PLURAL`, `MODEL`, `OPTION_ROUTE`, `ROUTE`, `ROUTE_NAME`, `TABLE`, `UPLOAD_ROUTE` | `routes/admin/{table}.php` |
| `packages/ui-generator/stubs/crud/routes.stub` | `LABEL_PLURAL`, `MODEL`, `ROUTE` | `resources/js/admin/src/pages/{Model}.routes.ts` |
| `packages/ui-generator/stubs/crud/upload-controller.stub` | `LABEL_PLURAL`, `MODEL`, `TABLE` | `app/Http/Api/V1/{Model}UploadController.php` |

### 2g. API publik yang deprecated

Belum ada API publik SmileCore yang ditandai `@deprecated` pada `1.0.0-rc3`. Bila suatu
saat ada, setiap anotasi wajib dicatat di tabel ini (kelas atau `Kelas::method`) beserta
pengganti dan versi sejak dinyatakan deprecated. Runtime deprecation trigger bersifat
opsional dan tidak boleh menghapus perilaku sebelum rilis MAJOR berikutnya.

`PublicApiSignatureContractTest` membandingkan tabel ini dengan anotasi `@deprecated`
yang benar-benar ada di `packages/*/src`, sehingga anotasi tanpa catatan menggagalkan gate.

| API | Pengganti | Sejak |
|---|---|---|

## 3. Yang internal (tidak dijamin)

Kelas berikut adalah detail implementasi dan boleh berubah di rilis minor:

- `SmileCore\Http\Pipeline`
- `SmileCore\Http\CallableRequestHandler`
- `SmileCore\Http\ArgumentResolver`
- `SmileCore\Api\OpenApi\OpenApiGenerator`

Kelas yang bertanda `@internal` (sekarang keempat kelas di atas) tidak pernah menjadi
bagian dari janji BC. Menambah `@internal` pada kelas atau method publik lain adalah
perubahan MINOR yang dicatat di `CHANGELOG.md`; method seperti itu tidak masuk §2b.
Constructor kelas yang dibuat service provider lewat container dapat ditandai
`@internal` dengan alasan yang sama.

## 4. Kebijakan kompatibilitas (BC)

SemVer dipakai untuk package: `MAJOR.MINOR.PATCH`. Sebelum `1.0.0`, `0.x` mengikuti
aturan yang sama agar upgrade tetap dapat diprediksi.

| Perubahan | Versi |
|---|---|
| Perbaikan bug yang tidak mengubah kontrak terdokumentasi, dokumentasi, pesan error | PATCH |
| Menambah kelas/interface/method, parameter opsional **di akhir**, config key baru dengan default, flag CLI baru, event baru | MINOR |
| Menghapus/rename kelas/interface/method publik, mengubah signature/tipe/return, memindahkan namespace, mengubah default config, menghapus config key, mengubah nama tabel/kolom auth, mengubah command/argumen/exit code, mengubah bentuk output stub, mengubah bentuk envelope REST | MAJOR |
| Menambah parameter wajib, mempersempit tipe yang diterima, memperluas tipe yang dikembalikan | MAJOR |
| Menambah method ke interface publik | MAJOR (kecuali interface ditandai internal) |
| Mengubah perilaku yang tidak terdokumentasi (urutan query, format log) | PATCH/MINOR sesuai dampak |

### Permukaan yang mengikuti versi framework

Satu nomor `SmileCore\Foundation\Version::CURRENT` dipakai oleh:

- seluruh package `smilecore/*`, termasuk `theme-aurora` beserta manifest `dist`-nya;
- `info.version` OpenAPI yang dihasilkan `bake` dan `api:docs`; default skeleton
  `api.openapi.version` menunjuk ke konstanta itu, dan aplikasi boleh menimpanya dengan
  versi API miliknya sendiri;
- `docs/openapi.json` dan `examples/DataSiswa/docs/openapi/students.json`.

Versi rilis aplikasi yang dibangun dengan SmileCore tetap milik aplikasi. Sampai `1.0.0`
final ditetapkan, seluruh permukaan di atas memakai `1.0.0-rc3`.

Aturan tambahan:

1. Config key yang tidak dikenal harus gagal, bukan diabaikan diam-diam; menambah key
   baru wajib punya default yang mempertahankan perilaku lama.
2. Perubahan pada daftar kelas di §2 wajib disertai entri `CHANGELOG.md` dan
   `UPGRADING.md` pada rilis yang sama.
3. Penghapusan wajib melewati minimal satu rilis MINOR dengan anotasi
   `@deprecated since x.y, use ...`; runtime deprecation trigger bersifat opsional.
4. Perubahan arsitektur atau dependency runtime baru tetap wajib ADR (blueprint §6).
5. Stub adalah API publik pada level nama placeholder dan path output; menambah
   placeholder baru bersifat MINOR, mengganti nama placeholder bersifat MAJOR.
6. Skema database auth hanya berubah lewat migration baru; migration yang sudah dirilis
   tidak diedit.

## 5. Prosedur perubahan API

1. Tulis ADR bila perubahan mengubah arsitektur, dependency, atau menghapus API.
2. Perbarui daftar §2, signature §2b, config key §2c, dan `CHANGELOG.md`; untuk
   perubahan MAJOR tambahkan langkah migrasi di `UPGRADING.md`.
3. Jalankan gate: PHPUnit, PHPStan, PHP-CS-Fixer, `bash tools/check-openapi.sh`, dan
   `npm --prefix docs run docs:check`.
4. Review menyebut kelas/interface yang terdampak dan jalur upgrade-nya.

## 6. Penjagaan otomatis dan batasnya

`tests/Unit/Docs/PublicApiContractTest.php` membandingkan §2 dan §3 dengan kelas di
`packages/*/src` tanpa autoload:

- setiap nama di §2 wajib cocok dengan tepat satu kelas/interface/enum package itu;
- setiap kelas/interface/enum publik yang tidak ber-`@internal` wajib ada di §2;
- §3 wajib sama persis dengan kelas ber-`@internal`;
- package ber-`src/` wajib punya bagian `### smilecore/<package>` di §2.

`tests/Unit/Docs/PublicApiSignatureContractTest.php` menjaga §2b dan §2c:

- setiap kelas publik non-`@internal` wajib punya daftar signature di §2b, dan setiap
  signature di §2b wajib ada di kode;
- yang dibandingkan persis: nama method, urutan dan nama parameter, tipe parameter,
  penanda `optional`, penanda `static`/variadic/by-reference, dan tipe balik;
- method/constructor ber-`@internal` tidak diwajibkan muncul dan tidak boleh memakai
  tipe kelas §3 di signature publik;
- setiap key yang dibaca lewat `Application::config()` atau `Config::string()` dan
  sejenisnya wajib ada di §2c, dan setiap key di §2c wajib muncul literal di kode atau
  berada di bawah section yang terbaca (untuk key bersarang seperti `auth.login.*`).

`tests/Unit/Docs/PublicApiSurfaceContractTest.php` menjaga §2c–§2f:

- setiap key §2c wajib ada di file config bawaan (skeleton atau stub auth) dengan nilai
  default yang sama; `array` hanya membekukan tipe, `Kelas::KONSTANTA` diresolusi, dan
  setiap key `env(...)` dihitung tanpa environment eksternal;
- setiap command di §2d wajib cocok dengan definisi Symfony Console: nama, argumen
  (wajib/opsional), opsi, dan himpunan exit code yang mungkin dikembalikan kelas command
  beserta parent non-Symfony-nya; command baru, opsi, atau `ExitCode::*` baru tanpa
  memperbarui §2d menggagalkan test;
- tabel exit code di `docs/cli.md` wajib sama dengan konstanta
  `SmileCore\Cli\Support\ExitCode` (nilai, nama, dan arti);
- §2e wajib sama dengan migration stub auth: nama tabel, nama kolom, tipe, panjang, index,
  unique, default, dan nullable;
- §2f wajib memuat setiap file di `packages/*/stubs/` beserta placeholder (kurung
  kurawal ganda berisi nama huruf besar) yang dipakai file itu, tidak boleh memuat
  placeholder yang tidak ada, dan setiap stub wajib punya path output relatif dengan pola
  `{Model}`, `{Class}`, `{table}`, `{name}`, atau `{timestamp}`.

Anotasi `@deprecated` sudah ditegakkan lewat §2g dan `PublicApiSignatureContractTest`.
Exit code untuk exception tak tertangani juga diuji: `Application` CLI mengembalikan
`ExitCode::FAILURE` (1), sesuai tabel di `docs/cli.md`. Urutan method di dalam satu kelas
juga dibandingkan dengan urutan di kode.
Key yang dibaca lewat helper package (`$this->stringValue($this->config(), 'x')`) kini
dicatat eksplisit di §2c dan diperiksa test terhadap file config bawaan serta pemanggil
helper-nya.
Path output stub kini dicatat di kolom ketiga §2f dan kelengkapannya diperiksa test kontrak;
path nyata yang ditulis generator diuji test integrasi generator (`BakeGeneratorTest`,
`BakeCrudTest`, `UiGeneratorTest`, `AuthInstallTest`).
Perubahan itu masih dijaga review, ADR, `CHANGELOG.md`, dan `UPGRADING.md`.
