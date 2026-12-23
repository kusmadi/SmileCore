<?php

declare(strict_types=1);

namespace SmileCore\Tests\Unit\Foundation;

use PHPUnit\Framework\TestCase;
use Psr\Container\ContainerInterface;
use SmileCore\Config\Config;
use SmileCore\Exception\ConfigurationException;
use SmileCore\Exception\SmileException;
use SmileCore\Foundation\Application;
use SmileCore\Foundation\Paths;
use SmileCore\Tests\Support\TempProject;

final class ApplicationTest extends TestCase
{
    private string $base;

    protected function setUp(): void
    {
        $this->base = TempProject::create();
    }

    protected function tearDown(): void
    {
        TempProject::remove($this->base);
    }

    public function testBootLoadsConfiguration(): void
    {
        $app = Application::create($this->base)->boot();

        self::assertTrue($app->booted());
        self::assertSame('Test App', $app->config('app.name'));
        self::assertSame('local', $app->environment());
        self::assertFalse($app->isProduction());
        self::assertSame('1.0.0-rc3', $app->version());
    }

    public function testBootIsIdempotent(): void
    {
        $app = Application::create($this->base)->boot();
        $config = $app->config();

        self::assertSame($app, $app->boot());
        self::assertSame($config, $app->config());
    }

    public function testCoreServicesAreAvailableFromContainer(): void
    {
        $app = Application::create($this->base)->boot();

        self::assertSame($app, $app->container()->get(Application::class));
        self::assertSame($app->container(), $app->container()->get(ContainerInterface::class));
        self::assertInstanceOf(Config::class, $app->container()->get(Config::class));
        self::assertInstanceOf(Paths::class, $app->container()->get(Paths::class));
    }

    public function testProvidersRegisterBeforeBoot(): void
    {
        $app = Application::create($this->base);
        $provider = new RecordingProvider($app);
        $app->register($provider)->boot();

        self::assertSame(['register', 'boot'], $provider->events);
    }

    public function testProviderCannotBeRegisteredAfterBoot(): void
    {
        $app = Application::create($this->base)->boot();

        $this->expectException(SmileException::class);

        $app->register(new RecordingProvider($app));
    }

    public function testDebugIsForcedOffInProduction(): void
    {
        TempProject::remove($this->base);
        $this->base = TempProject::create(['env' => 'production', 'debug' => true]);

        $app = Application::create($this->base)->boot();

        self::assertTrue($app->isProduction());
        self::assertFalse($app->debug());
    }

    public function testMissingAppNameFailsClosed(): void
    {
        TempProject::remove($this->base);
        $this->base = TempProject::create(['name' => '']);

        $this->expectException(ConfigurationException::class);
        $this->expectExceptionMessage('"name" wajib diisi');

        Application::create($this->base)->boot();
    }

    public function testUnknownEnvironmentFailsClosed(): void
    {
        TempProject::remove($this->base);
        $this->base = TempProject::create(['env' => 'staging-area']);

        $this->expectException(ConfigurationException::class);
        $this->expectExceptionMessage('env');

        Application::create($this->base)->boot();
    }

    public function testProductionWithoutApplicationKeyFailsClosed(): void
    {
        TempProject::remove($this->base);
        $this->base = TempProject::create(['env' => 'production', 'key' => '']);

        $this->expectException(ConfigurationException::class);
        $this->expectExceptionMessage('APP_KEY');

        Application::create($this->base)->boot();
    }

    public function testShortApplicationKeyStillBootsButIsReportedByDoctor(): void
    {
        TempProject::remove($this->base);
        $this->base = TempProject::create(['key' => 'too-short']);

        $app = Application::create($this->base)->boot();

        self::assertTrue($app->booted());
        self::assertSame('too-short', $app->config('app.key'));
    }
}
