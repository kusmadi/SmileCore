<?php

declare(strict_types=1);

namespace SmileCore\Tests\Integration;

use PHPUnit\Framework\TestCase;
use RuntimeException;
use SmileCore\Cli\Command\QueueWorkCommand;
use SmileCore\Queue\ConfigurableJob;
use SmileCore\Queue\Job;
use SmileCore\Queue\Queue;
use SmileCore\Tests\Support\Queue\RecordingJob;
use SmileCore\Tests\Support\TempProject;
use Symfony\Component\Console\Tester\CommandTester;

/**
 * `queue:work` bootstraps the project, drains the configured queue once, and maps the
 * outcome to a documented exit code. The temporary project seeds its own array driver
 * during boot, so the command sees real jobs without a database.
 */
final class QueueWorkCommandTest extends TestCase
{
    /**
     * @var list<string>
     */
    private array $temporary = [];

    private string $workspace;

    private string $previousDirectory;

    protected function setUp(): void
    {
        $this->workspace = sys_get_temp_dir() . '/smilecore-queue-' . bin2hex(random_bytes(8));
        mkdir($this->workspace, 0775, true);

        $this->previousDirectory = (string) getcwd();
    }

    protected function tearDown(): void
    {
        chdir($this->previousDirectory);
        Queue::forget();

        foreach ($this->temporary as $project) {
            TempProject::remove($project);
        }

        $this->temporary = [];
        TempProject::remove($this->workspace);

        parent::tearDown();
    }

    public function testProcessesSeededJobsAndReportsTheSummary(): void
    {
        chdir($this->queueProject([new RecordingJob(), new RecordingJob()]));

        $tester = new CommandTester(new QueueWorkCommand());

        self::assertSame(0, $tester->execute([]), $tester->getDisplay());
        self::assertStringContainsString('Queue "default": 2 diproses, 0 gagal, 0 dilepas. Antrean kosong.', $tester->getDisplay());
    }

    public function testOnceProcessesAtMostOneJob(): void
    {
        chdir($this->queueProject([new RecordingJob(), new RecordingJob()]));

        $tester = new CommandTester(new QueueWorkCommand());

        self::assertSame(0, $tester->execute(['--once' => true]), $tester->getDisplay());
        self::assertStringContainsString('Queue "default": 1 diproses, 0 gagal, 0 dilepas.', $tester->getDisplay());
        self::assertStringNotContainsString('Antrean kosong.', $tester->getDisplay());
    }

    public function testFailedJobProducesAFailureExitCode(): void
    {
        chdir($this->queueProject([new AlwaysFailingCliJob()]));

        $tester = new CommandTester(new QueueWorkCommand());

        self::assertSame(1, $tester->execute([]), $tester->getDisplay());
        self::assertStringContainsString('Queue "default": 0 diproses, 1 gagal, 0 dilepas.', $tester->getDisplay());
    }

    public function testEmptyQueueIsASuccess(): void
    {
        chdir($this->queueProject([]));

        $tester = new CommandTester(new QueueWorkCommand());

        self::assertSame(0, $tester->execute([]), $tester->getDisplay());
        self::assertStringContainsString('Queue "default": 0 diproses, 0 gagal, 0 dilepas. Antrean kosong.', $tester->getDisplay());
    }

    public function testRejectsInvalidOptionsAndFailsOutsideAProject(): void
    {
        chdir($this->queueProject([]));

        $emptyQueue = new CommandTester(new QueueWorkCommand());

        self::assertSame(2, $emptyQueue->execute(['--queue' => '']));
        self::assertStringContainsString('--queue harus nama queue yang valid.', $emptyQueue->getDisplay());

        $invalidLimit = new CommandTester(new QueueWorkCommand());

        self::assertSame(2, $invalidLimit->execute(['--max-jobs' => 'banyak']));
        self::assertStringContainsString('--max-jobs harus angka 0–9999.', $invalidLimit->getDisplay());

        chdir($this->workspace);

        $outside = new CommandTester(new QueueWorkCommand());

        self::assertSame(3, $outside->execute([]));
        self::assertStringContainsString('Tidak berada di dalam proyek SmileCore', $outside->getDisplay());
    }

    /**
     * A project that registers the queue provider and seeds the array driver at boot.
     *
     * @param list<Job> $jobs
     */
    private function queueProject(array $jobs): string
    {
        $project = TempProject::create();
        $this->temporary[] = $project;

        $provider = 'SeedQueueProvider' . bin2hex(random_bytes(4));
        $pushes = '';

        foreach ($jobs as $job) {
            $pushes .= sprintf("        Queue::push(new \\%s());\n", $job::class);
        }

        TempProject::writeFile($project, 'vendor/autoload.php', "<?php\n\nrequire "
            . var_export(dirname(__DIR__, 2) . '/vendor/autoload.php', true) . ";\n");

        TempProject::writeConfig($project, 'queue', [
            'default' => 'array',
            'default_queue' => 'default',
            'max_attempts' => 3,
            'retry_after' => 60,
            'connections' => [
                'array' => ['driver' => 'array'],
            ],
        ]);

        TempProject::writeFile($project, 'app/Providers/' . $provider . '.php', "<?php\n\n"
            . "declare(strict_types=1);\n\n"
            . "namespace App\\Providers;\n\n"
            . "use SmileCore\\Foundation\\ServiceProvider;\n"
            . "use SmileCore\\Queue\\Queue;\n\n"
            . "final class {$provider} extends ServiceProvider\n"
            . "{\n"
            . "    public function register(): void\n"
            . "    {\n"
            . "    }\n\n"
            . "    public function boot(): void\n"
            . "    {\n"
            . $pushes
            . "    }\n"
            . "}\n");

        TempProject::writeFile($project, 'bootstrap/app.php', "<?php\n\n"
            . "declare(strict_types=1);\n\n"
            . "use App\\Providers\\{$provider};\n"
            . "use SmileCore\\Foundation\\Application;\n"
            . "use SmileCore\\Queue\\QueueServiceProvider;\n\n"
            . "require_once __DIR__ . '/../app/Providers/{$provider}.php';\n\n"
            . "\$app = Application::create(dirname(__DIR__));\n"
            . "\$app->register(new QueueServiceProvider(\$app));\n"
            . "\$app->register(new {$provider}(\$app));\n\n"
            . "return \$app;\n");

        TempProject::writeFile($project, 'composer.json', "{\n    \"name\": \"smilecodes/queue-test\"\n}\n");

        return $project;
    }
}

/**
 * A job that exhausts its single attempt, so the worker stores it as failed.
 */
final class AlwaysFailingCliJob implements ConfigurableJob
{
    public function handle(): void
    {
        throw new RuntimeException('job gagal');
    }

    public function queueName(): string
    {
        return 'default';
    }

    public function maxAttempts(): int
    {
        return 1;
    }

    public function retryAfter(): int
    {
        return 0;
    }
}
