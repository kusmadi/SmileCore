<?php

declare(strict_types=1);

namespace SmileCore\Tests\Unit\Storage;

use GuzzleHttp\Psr7\UploadedFile;
use PHPUnit\Framework\TestCase;
use SmileCore\Storage\Disk;
use SmileCore\Storage\Exception\InvalidPathException;
use SmileCore\Storage\Exception\InvalidUploadException;
use SmileCore\Storage\StorageManager;
use SmileCore\Storage\Upload;
use SmileCore\Tests\Support\TempProject;

final class StorageTest extends TestCase
{
    private const PNG = 'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mP8z8BQDwAEhQGAhKmMIQAAAABJRU5ErkJggg==';

    private string $base = '';

    protected function setUp(): void
    {
        $this->base = sys_get_temp_dir() . '/smilecore-storage-' . bin2hex(random_bytes(6));
        mkdir($this->base, 0775, true);
    }

    protected function tearDown(): void
    {
        TempProject::remove($this->base);
    }

    public function testDiskWritesReadsAndDeletesInsideItsRoot(): void
    {
        $disk = new Disk($this->base, 'private');

        $relative = $disk->put('avatars/user-1.png', 'contents');

        self::assertSame('avatars/user-1.png', $relative);
        self::assertTrue($disk->exists($relative));
        self::assertSame('contents', $disk->read($relative));
        self::assertSame(8, $disk->size($relative));
        self::assertNull($disk->url($relative));
        self::assertNull($disk->read('missing.png'));
        self::assertTrue($disk->delete($relative));
        self::assertFalse($disk->exists($relative));
    }

    public function testRejectsTraversalAbsoluteAndUnsupportedPaths(): void
    {
        $disk = new Disk($this->base);

        foreach (['../outside.txt', '/etc/passwd', 'a/../../b.txt', "a\0b.txt", 'a\\b.txt', 'a//b.txt', ''] as $path) {
            try {
                $disk->put($path, 'x');
                self::fail(sprintf('Path "%s" seharusnya ditolak.', $path));
            } catch (InvalidPathException) {
                self::assertTrue(true);
            }
        }

        self::assertFileDoesNotExist(dirname($this->base) . '/outside.txt');
    }

    public function testAcceptsValidUploadAndDerivesExtensionFromDetectedType(): void
    {
        $upload = $this->upload();

        $file = $upload->store($this->file(base64_decode(self::PNG, true) ?: '', 'shell.php', 'application/x-php'));

        self::assertSame('image/png', $file->mimeType);
        self::assertStringEndsWith('.png', $file->path);
        self::assertStringNotContainsString('shell.php', $file->path);
        self::assertSame('private', $file->disk);
        self::assertMatchesRegularExpression('#^uploads/\d{4}/\d{2}/[a-f0-9]{32}\.png$#', $file->path);
        self::assertFileExists($this->base . '/storage/app/private/' . $file->path);
        self::assertSame(0640, fileperms($this->base . '/storage/app/private/' . $file->path) & 0777);
    }

    public function testRejectsDisguisedPhpFile(): void
    {
        $upload = $this->upload();

        $this->expectException(InvalidUploadException::class);
        $this->expectExceptionMessage('Tipe file tidak diizinkan');

        $upload->store($this->file('<?php echo "pwned";', 'photo.png', 'image/png'));
    }

    public function testRejectsOversizedUpload(): void
    {
        $upload = $this->upload(['max_bytes' => 10]);

        $this->expectException(InvalidUploadException::class);
        $this->expectExceptionMessage('melebihi batas');

        $upload->store($this->file(base64_decode(self::PNG, true) ?: ''));
    }

    public function testRejectsImageOverThePixelBudget(): void
    {
        $upload = $this->upload(['mime' => ['image/png' => 'png'], 'max_image_pixels' => 0]);

        $this->expectException(InvalidUploadException::class);
        $this->expectExceptionMessage('gambar tidak valid');

        $upload->store($this->file(base64_decode(self::PNG, true) ?: '', 'bomb.png', 'image/png'));
    }

    public function testReencodeImageStripsTrailingPayloadWhenGdIsAvailable(): void
    {
        if (!function_exists('imagecreatefromstring') || !function_exists('imagepng')) {
            self::markTestSkipped('Ekstensi gd tidak tersedia.');
        }

        $payload = base64_decode(self::PNG, true) ?: '';
        $malicious = $payload . "<?php echo 'payload'; ?>";
        $upload = $this->upload(['reencode_images' => true]);

        $file = $upload->store($this->file($malicious, 'photo.png', 'image/png'));
        $stored = (string) file_get_contents($this->base . '/storage/app/private/' . $file->path);

        self::assertStringStartsWith("\x89PNG\r\n\x1a\n", $stored);
        self::assertStringNotContainsString('payload', $stored);
        self::assertNotSame($malicious, $stored);
        self::assertIsArray(getimagesizefromstring($stored));
    }

    public function testClamavScannerAcceptsCleanUploadAndRejectsInfectedUpload(): void
    {
        $clean = $this->base . '/clamav-clean.sh';
        $infected = $this->base . '/clamav-infected.sh';
        file_put_contents($clean, "#!/bin/sh\nexit 0\n");
        file_put_contents($infected, "#!/bin/sh\nexit 1\n");
        chmod($clean, 0755);
        chmod($infected, 0755);

        $bytes = base64_decode(self::PNG, true) ?: '';
        $accepted = $this->upload(['clamav' => ['enabled' => true, 'command' => $clean]])
            ->store($this->file($bytes, 'clean.png', 'image/png'));

        self::assertFileExists($this->base . '/storage/app/private/' . $accepted->path);

        $this->expectException(InvalidUploadException::class);
        $this->expectExceptionMessage('antivirus');

        $this->upload(['clamav' => ['enabled' => true, 'command' => $infected]])
            ->store($this->file($bytes, 'infected.png', 'image/png'));
    }

    public function testClamavScannerErrorRejectsUpload(): void
    {
        $broken = $this->base . '/clamav-broken.sh';
        file_put_contents($broken, "#!/bin/sh\nexit 2\n");
        chmod($broken, 0755);

        $this->expectException(InvalidUploadException::class);
        $this->expectExceptionMessage('Upload gagal');

        $this->upload(['clamav' => ['enabled' => true, 'command' => $broken]])
            ->store($this->file(base64_decode(self::PNG, true) ?: '', 'photo.png', 'image/png'));
    }

    public function testRejectsPhpUploadError(): void
    {
        $upload = $this->upload();

        $this->expectException(InvalidUploadException::class);
        $this->expectExceptionMessage('Upload gagal');

        $upload->store(new UploadedFile('', null, UPLOAD_ERR_INI_SIZE, 'big.zip', 'application/zip'));
    }

    public function testManagerRejectsUnknownDiskAndRemoteDriver(): void
    {
        $manager = new StorageManager([
            'default' => 'private',
            'disks' => [
                'private' => ['driver' => 'local', 'root' => 'storage/app/private'],
                's3' => ['driver' => 's3', 'root' => 'bucket'],
            ],
        ], $this->base);

        self::assertSame($this->base . '/storage/app/private', $manager->disk()->root());

        $this->expectException(\SmileCore\Exception\ConfigurationException::class);

        $manager->disk('s3');
    }

    /**
     * @param array<string, mixed> $config
     */
    private function upload(array $config = []): Upload
    {
        $manager = new StorageManager([
            'default' => 'private',
            'disks' => [
                'private' => ['driver' => 'local', 'root' => 'storage/app/private'],
            ],
        ], $this->base);

        return new Upload($manager, $config + ['directory' => 'uploads']);
    }

    private function file(string $contents, string $name = 'file.png', string $mime = 'image/png'): UploadedFile
    {
        $path = $this->base . '/tmp-' . bin2hex(random_bytes(4));
        file_put_contents($path, $contents);

        return new UploadedFile($path, strlen($contents), UPLOAD_ERR_OK, $name, $mime);
    }
}
