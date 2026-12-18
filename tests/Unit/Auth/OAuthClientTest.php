<?php

declare(strict_types=1);

namespace SmileCore\Tests\Unit\Auth;

use PHPUnit\Framework\TestCase;
use SmileCore\Auth\OAuth\OAuthClient;
use SmileCore\Exception\SmileException;

final class OAuthClientTest extends TestCase
{
    public function testAuthorizationCodeExchangeAndProfileUseTransportWithoutNetwork(): void
    {
        $calls = [];
        $transport = static function (string $method, string $url, array $headers, string $body) use (&$calls): array {
            $calls[] = [$method, $url, $headers, $body];

            if (str_contains($url, 'token')) {
                return ['status' => 200, 'body' => '{"access_token":"token-123","token_type":"bearer"}'];
            }

            return ['status' => 200, 'body' => '{"sub":"abc","email":"budi@example.test","email_verified":true,"name":"Budi"}'];
        };
        $client = new OAuthClient([
            'google' => [
                'client_id' => 'client-id',
                'client_secret' => 'client-secret',
                'redirect_uri' => 'https://app.test/auth/oauth/google/callback',
            ],
        ], true, $transport);

        $url = $client->authorizationUrl('google', 'state-1');
        self::assertStringContainsString('accounts.google.com/o/oauth2/v2/auth?', $url);
        self::assertStringContainsString('state=state-1', $url);
        self::assertStringContainsString('client_id=client-id', $url);
        self::assertSame('token-123', $client->exchangeCode('google', 'code-1'));
        $profile = $client->fetchUser('google', 'token-123');
        self::assertSame(['id' => 'abc', 'email' => 'budi@example.test', 'name' => 'Budi', 'email_verified' => true], $profile);
        self::assertSame('POST', $calls[0][0]);
        self::assertStringContainsString('code=code-1', $calls[0][3]);
        self::assertSame('Bearer token-123', $calls[1][2]['Authorization']);
    }

    public function testRejectsUnknownProviderAndMissingCredentials(): void
    {
        $client = new OAuthClient([], true, static fn (): array => ['status' => 200]);

        self::assertFalse($client->hasProvider('unknown'));

        $this->expectException(SmileException::class);
        $client->authorizationUrl('google', 'state');
    }
}
