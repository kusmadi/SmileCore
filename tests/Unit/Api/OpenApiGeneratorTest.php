<?php

declare(strict_types=1);

namespace SmileCore\Tests\Unit\Api;

use PHPUnit\Framework\TestCase;
use SmileCore\Api\OpenApi\OpenApiGenerator;
use SmileCore\Routing\Router;

final class OpenApiGeneratorTest extends TestCase
{
    public function testDescribesRegisteredVersionOneRoutesOnly(): void
    {
        $router = new Router();
        $router->post('/api/v1/students', static fn (): string => '')->name('api.v1.students.store');
        $router->get('/api/v1/students', static fn (): string => '')->name('api.v1.students.index');
        $router->get('/api/v1/students/{id}', static fn (): string => '')->where('id', '\\d+')->name('api.v1.students.show');
        $router->get('/api/v2/students', static fn (): string => '')->name('api.v2.students.index');
        $router->get('/web', static fn (): string => '')->name('web.home');

        $generator = new OpenApiGenerator([
            'middleware' => ['throttle'],
            'openapi' => [
                'title' => 'Sekolah API',
                'version' => '2.0.0',
                'description' => 'Dokumen uji.',
                'schemas' => ['Student' => ['type' => 'object']],
                'operations' => [
                    'GET /api/v1/students' => ['summary' => 'Daftar siswa'],
                ],
            ],
        ], 'v1');

        $spec = $generator->generate($router);

        self::assertSame('3.1.0', $spec['openapi']);
        self::assertSame('Sekolah API', $spec['info']['title']);

        $paths = $spec['paths'];
        self::assertIsArray($paths);
        self::assertArrayHasKey('/api/v1/students', $paths);
        self::assertArrayHasKey('/api/v1/students/{id}', $paths);
        self::assertArrayNotHasKey('/api/v2/students', $paths);
        self::assertArrayNotHasKey('/web', $paths);

        $index = $paths['/api/v1/students']['get'];
        self::assertSame('Daftar siswa', $index['summary']);
        self::assertSame('students_index', $index['operationId']);
        self::assertSame(['students'], $index['tags']);
        self::assertArrayHasKey('429', $index['responses']);

        $show = $paths['/api/v1/students/{id}']['get'];
        self::assertSame('integer', $show['parameters'][0]['schema']['type']);

        $schemas = $spec['components']['schemas'];
        self::assertIsArray($schemas);
        self::assertArrayHasKey('Error', $schemas);
        self::assertArrayHasKey('Student', $schemas);
    }

    public function testJsonIsDeterministicAndPrettyPrinted(): void
    {
        $router = new Router();
        $router->get('/api/v1/health', static fn (): string => '')->name('api.v1.health');

        $generator = new OpenApiGenerator(['openapi' => ['title' => 'Uji']], 'v1');
        $json = $generator->toJson($generator->generate($router));

        self::assertStringContainsString("\n    \"openapi\": \"3.1.0\"", $json);
        self::assertStringEndsWith("\n", $json);

        $decoded = json_decode($json, true, 512, JSON_THROW_ON_ERROR);
        self::assertIsArray($decoded);
    }

    public function testSecuritySchemeAndSecurityRequirementAreEmitted(): void
    {
        $router = new Router();
        $router->get('/api/v1/me', static fn (): string => '');

        $generator = new OpenApiGenerator(['openapi' => [
            'security' => [['bearerAuth' => []]],
            'security_schemes' => [
                'bearerAuth' => ['type' => 'http', 'scheme' => 'bearer'],
            ],
        ]], 'v1');

        $spec = $generator->generate($router);

        self::assertSame([['bearerAuth' => []]], $spec['security']);

        $components = $spec['components'];
        self::assertIsArray($components);
        self::assertSame(['bearerAuth' => ['type' => 'http', 'scheme' => 'bearer']], $components['securitySchemes']);

        $paths = $spec['paths'];
        self::assertIsArray($paths);
        self::assertArrayHasKey('401', $paths['/api/v1/me']['get']['responses']);
    }

    public function testEmptyVersionProducesAnObjectForPaths(): void
    {
        $generator = new OpenApiGenerator([], 'v9');
        $json = $generator->toJson($generator->generate(new Router()));

        self::assertStringContainsString('"paths": {}', $json);
    }
}
