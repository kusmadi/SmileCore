<?php

declare(strict_types=1);

namespace SmileCore\Auth\OAuth;

use Closure;
use SmileCore\Exception\SmileException;

/**
 * Klien OAuth2 generik untuk provider bawaan Google dan GitHub.
 *
 * Semua pertukaran HTTP dapat diganti lewat `$transport` (dipakai test tanpa jaringan).
 * Kredensial dan redirect URI wajib diisi di `config/auth.php` → `oauth.providers`.
 */
final class OAuthClient
{
    /**
     * @var array<string, array{authorize_url: string, token_url: string, user_url: string, emails_url: ?string, scope: string}>
     */
    private const DEFAULTS = [
        'google' => [
            'authorize_url' => 'https://accounts.google.com/o/oauth2/v2/auth',
            'token_url' => 'https://oauth2.googleapis.com/token',
            'user_url' => 'https://www.googleapis.com/oauth2/v3/userinfo',
            'emails_url' => null,
            'scope' => 'openid email profile',
        ],
        'github' => [
            'authorize_url' => 'https://github.com/login/oauth/authorize',
            'token_url' => 'https://github.com/login/oauth/access_token',
            'user_url' => 'https://api.github.com/user',
            'emails_url' => 'https://api.github.com/user/emails',
            'scope' => 'read:user user:email',
        ],
    ];

    /**
     * @var array<string, array<string, mixed>>
     */
    private array $providers = [];

    /**
     * @var (Closure(string, string, array<string, string>, string): array{status: int, headers?: array<string, string>, body?: string})|null
     */
    private ?Closure $transport;

    /**
     * @param array<string, mixed> $providers
     * @param (Closure(string, string, array<string, string>, string): array{status: int, headers?: array<string, string>, body?: string})|null $transport
     */
    public function __construct(
        array $providers = [],
        private readonly bool $enabled = true,
        ?Closure $transport = null,
    ) {
        $this->transport = $transport;

        foreach (self::DEFAULTS as $name => $default) {
            $configured = $providers[$name] ?? [];
            $this->providers[$name] = $default + (is_array($configured) ? $configured : []);
        }
    }

    public function enabled(): bool
    {
        return $this->enabled;
    }

    public function hasProvider(string $name): bool
    {
        return isset($this->providers[$name]);
    }

    public function authorizationUrl(string $provider, string $state): string
    {
        $config = $this->provider($provider);
        $query = http_build_query([
            'client_id' => $this->required($config, 'client_id', $provider),
            'redirect_uri' => $this->required($config, 'redirect_uri', $provider),
            'response_type' => 'code',
            'scope' => (string) $config['scope'],
            'state' => $state,
        ], '', '&', PHP_QUERY_RFC3986);

        return (string) $config['authorize_url'] . '?' . $query;
    }

    public function exchangeCode(string $provider, string $code): string
    {
        $config = $this->provider($provider);
        $body = http_build_query([
            'client_id' => $this->required($config, 'client_id', $provider),
            'client_secret' => $this->required($config, 'client_secret', $provider),
            'code' => $code,
            'redirect_uri' => $this->required($config, 'redirect_uri', $provider),
            'grant_type' => 'authorization_code',
        ], '', '&', PHP_QUERY_RFC3986);
        $response = $this->request(
            'POST',
            (string) $config['token_url'],
            [
                'Accept' => 'application/json',
                'Content-Type' => 'application/x-www-form-urlencoded',
            ],
            $body,
        );

        if ($response['status'] < 200 || $response['status'] >= 300) {
            throw new SmileException(sprintf('Penukaran kode OAuth %s gagal (HTTP %d).', $provider, $response['status']));
        }

        $decoded = json_decode($response['body'], true);

        if (!is_array($decoded)) {
            $decoded = [];
            parse_str($response['body'], $decoded);
        }

        $token = $decoded['access_token'] ?? null;

        if (!is_string($token) || $token === '') {
            throw new SmileException(sprintf('Provider OAuth %s tidak mengembalikan access_token.', $provider));
        }

        return $token;
    }

    /**
     * @return array{id: string, email: ?string, name: ?string, email_verified: bool}
     */
    public function fetchUser(string $provider, string $accessToken): array
    {
        $config = $this->provider($provider);
        $response = $this->request('GET', (string) $config['user_url'], [
            'Accept' => 'application/json',
            'Authorization' => 'Bearer ' . $accessToken,
            'User-Agent' => 'SmileCore',
        ], '');

        if ($response['status'] < 200 || $response['status'] >= 300) {
            throw new SmileException(sprintf('Gagal mengambil profil OAuth %s (HTTP %d).', $provider, $response['status']));
        }

        $profile = json_decode($response['body'], true);

        if (!is_array($profile)) {
            throw new SmileException(sprintf('Profil OAuth %s bukan JSON yang valid.', $provider));
        }

        $id = $profile['sub'] ?? $profile['id'] ?? null;
        $email = is_string($profile['email'] ?? null) && $profile['email'] !== '' ? mb_strtolower($profile['email']) : null;
        $name = is_string($profile['name'] ?? null) && $profile['name'] !== '' ? $profile['name'] : (is_string($profile['login'] ?? null) ? $profile['login'] : null);
        $verified = ($profile['email_verified'] ?? $profile['verified'] ?? false) === true;

        if ($email === null && is_string($config['emails_url'] ?? null) && $config['emails_url'] !== '') {
            $emailResponse = $this->request('GET', $config['emails_url'], [
                'Accept' => 'application/json',
                'Authorization' => 'Bearer ' . $accessToken,
                'User-Agent' => 'SmileCore',
            ], '');

            if ($emailResponse['status'] >= 200 && $emailResponse['status'] < 300) {
                $emails = json_decode($emailResponse['body'], true);

                if (is_array($emails)) {
                    foreach ($emails as $entry) {
                        if (is_array($entry) && is_string($entry['email'] ?? null) && ($entry['primary'] ?? false) === true && ($entry['verified'] ?? false) === true) {
                            $email = mb_strtolower($entry['email']);
                            $verified = true;
                            break;
                        }
                    }
                }
            }
        }

        if (!is_scalar($id) || (string) $id === '') {
            throw new SmileException(sprintf('Profil OAuth %s tidak memiliki id pengguna.', $provider));
        }

        return [
            'id' => (string) $id,
            'email' => $email,
            'name' => $name,
            'email_verified' => $verified,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function provider(string $name): array
    {
        $config = $this->providers[$name] ?? null;

        if (!is_array($config)) {
            throw new SmileException(sprintf('Provider OAuth "%s" tidak dikenal.', $name));
        }

        return $config;
    }

    /**
     * @param array<string, mixed> $config
     */
    private function required(array $config, string $key, string $provider): string
    {
        $value = $config[$key] ?? null;

        if (!is_string($value) || $value === '') {
            throw new SmileException(sprintf('auth.oauth.providers.%s.%s wajib diisi.', $provider, $key));
        }

        return $value;
    }

    /**
     * @param array<string, string> $headers
     *
     * @return array{status: int, headers: array<string, string>, body: string}
     */
    private function request(string $method, string $url, array $headers, string $body): array
    {
        if ($this->transport instanceof Closure) {
            $response = ($this->transport)($method, $url, $headers, $body);
        } else {
            $scheme = parse_url($url, PHP_URL_SCHEME);

            if ($scheme !== 'https') {
                throw new SmileException('Endpoint OAuth harus memakai HTTPS.');
            }

            $lines = [];

            foreach ($headers as $name => $value) {
                $lines[] = $name . ': ' . $value;
            }

            $context = stream_context_create(['http' => [
                'method' => $method,
                'header' => implode("\r\n", $lines),
                'content' => $body,
                'ignore_errors' => true,
                'follow_location' => 0,
                'timeout' => 10,
            ]]);
            $data = @file_get_contents($url, false, $context);
            $rawHeaders = http_get_last_response_headers();

            if ($data === false && $rawHeaders === null) {
                throw new SmileException('Endpoint OAuth tidak dapat dihubungi.');
            }

            $status = 0;
            $responseHeaders = [];

            foreach ($rawHeaders ?? [] as $line) {
                if (preg_match('/^HTTP\/\S+\s+(\d{3})/', $line, $matches) === 1) {
                    $status = (int) $matches[1];
                    $responseHeaders = [];
                    continue;
                }

                $position = strpos($line, ':');

                if ($position !== false) {
                    $responseHeaders[strtolower(trim(substr($line, 0, $position)))] = trim(substr($line, $position + 1));
                }
            }

            $response = ['status' => $status, 'headers' => $responseHeaders, 'body' => is_string($data) ? $data : '' ];
        }

        if (!is_array($response) || !isset($response['status']) || !is_numeric($response['status'])) {
            throw new SmileException('Transport OAuth tidak mengembalikan status HTTP yang valid.');
        }

        /** @var array<string, string> $responseHeaders */
        $responseHeaders = [];

        if (is_array($response['headers'] ?? null)) {
            foreach ($response['headers'] as $name => $value) {
                if (is_string($value)) {
                    $responseHeaders[(string) $name] = $value;
                }
            }
        }

        return [
            'status' => (int) $response['status'],
            'headers' => $responseHeaders,
            'body' => is_string($response['body'] ?? null) ? $response['body'] : '',
        ];
    }
}
