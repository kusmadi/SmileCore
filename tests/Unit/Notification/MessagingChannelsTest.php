<?php

declare(strict_types=1);

namespace SmileCore\Tests\Unit\Notification;

use PHPUnit\Framework\TestCase;
use SmileCore\Container\Container;
use SmileCore\Exception\ConfigurationException;
use SmileCore\Exception\SmileException;
use SmileCore\Notification\ArrayMailer;
use SmileCore\Notification\FcmSender;
use SmileCore\Notification\GoogleFcmSender;
use SmileCore\Notification\Notification;
use SmileCore\Notification\NotificationManager;
use SmileCore\Notification\NotificationStore;
use SmileCore\Notification\Notifier;
use SmileCore\Notification\WebhookSender;

final class MessagingChannelsTest extends TestCase
{
    public function testWhatsAppCloudApiPayloadAndRecipient(): void
    {
        $sender = new MessagingRecordingSender();
        $notifier = $this->notifier($sender, new MessagingRecordingFcmSender(), [
            'whatsapp' => [
                'driver' => 'whatsapp',
                'phone_number_id' => '123456',
                'token' => 'rahasia-wa',
                'api_version' => 'v21.0',
            ],
        ]);
        $notifiable = new MessagingTarget(['whatsapp' => '+62 812-3456-7890']);
        $notification = new MessagingNotification('whatsapp');

        self::assertSame(['whatsapp'], $notifier->send($notifiable, $notification));
        self::assertCount(1, $sender->requests);
        self::assertSame('https://graph.facebook.com/v21.0/123456/messages', $sender->requests[0]['url']);
        self::assertSame('Bearer rahasia-wa', $sender->requests[0]['headers']['Authorization'] ?? '');

        $body = json_decode($sender->requests[0]['body'], true, 512, JSON_THROW_ON_ERROR);
        self::assertSame('whatsapp', $body['messaging_product']);
        self::assertSame('6281234567890', $body['to']);
        self::assertSame('pesan teks', $body['text']['body']);
    }

    public function testWhatsAppRejectsMissingConfigOrRecipient(): void
    {
        $sender = new MessagingRecordingSender();

        $missingConfig = $this->notifier($sender, new MessagingRecordingFcmSender(), [
            'whatsapp' => ['driver' => 'whatsapp', 'phone_number_id' => '', 'token' => ''],
        ]);

        try {
            $missingConfig->send(new MessagingTarget(['whatsapp' => '62812']), new MessagingNotification('whatsapp'));
            self::fail('Konfigurasi kosong harus ditolak.');
        } catch (ConfigurationException $exception) {
            self::assertStringContainsString('phone_number_id', $exception->getMessage());
        }

        $configured = $this->notifier($sender, new MessagingRecordingFcmSender(), [
            'whatsapp' => ['driver' => 'whatsapp', 'phone_number_id' => '1', 'token' => 'x'],
        ]);
        $this->expectException(ConfigurationException::class);
        $configured->send(new MessagingTarget([]), new MessagingNotification('whatsapp'));
    }

    public function testFcmBuildsMessageAndUsesSender(): void
    {
        $fcm = new MessagingRecordingFcmSender();
        $notifier = $this->notifier(new MessagingRecordingSender(), $fcm, [
            'fcm' => ['driver' => 'fcm'],
        ]);
        $notifiable = new MessagingTarget(['fcm' => ['token' => 'device-token-1']]);

        self::assertSame(['fcm'], $notifier->send($notifiable, new MessagingNotification('fcm')));
        self::assertCount(1, $fcm->messages);
        self::assertSame('device-token-1', $fcm->messages[0]['token']);
        self::assertSame('Judul', $fcm->messages[0]['notification']['title']);
        self::assertSame('pesan teks', $fcm->messages[0]['notification']['body']);
        self::assertSame('7', $fcm->messages[0]['data']['student_id'] ?? null);
    }

    public function testFcmRejectsNonSuccessStatusAndMissingToken(): void
    {
        $failing = new MessagingRecordingFcmSender(500);
        $notifier = $this->notifier(new MessagingRecordingSender(), $failing, [
            'fcm' => ['driver' => 'fcm'],
        ]);

        try {
            $notifier->send(new MessagingTarget(['fcm' => 'token']), new MessagingNotification('fcm'));
            self::fail('Status 500 harus gagal.');
        } catch (SmileException $exception) {
            self::assertStringContainsString('HTTP 500', $exception->getMessage());
        }

        $this->expectException(ConfigurationException::class);
        $notifier->send(new MessagingTarget([]), new MessagingNotification('fcm'));
    }

    public function testGoogleFcmSenderFailsClearlyWithoutServiceAccount(): void
    {
        $sender = new GoogleFcmSender('project', '');

        $this->expectException(ConfigurationException::class);
        $this->expectExceptionMessage('service_account');

        $sender->send(['token' => 'abc']);
    }

    /**
     * @param array<string, array<string, mixed>> $extraChannels
     */
    private function notifier(WebhookSender $sender, FcmSender $fcm, array $extraChannels): Notifier
    {
        return new Notifier(new NotificationManager(array_merge([
            'mail' => ['driver' => 'mail'],
            'database' => ['driver' => 'database'],
            'webhook' => ['driver' => 'webhook', 'secret' => ''],
        ], $extraChannels), new Container(), new ArrayMailer(), new MessagingRecordingStore(), $sender, $fcm));
    }
}

final class MessagingRecordingStore implements NotificationStore
{
    public function create(mixed $notifiable, Notification $notification, array $data): string
    {
        return '1';
    }
}

final class MessagingRecordingSender implements WebhookSender
{
    /**
     * @var list<array{url: string, body: string, headers: array<string, string>}>
     */
    public array $requests = [];

    public function post(string $url, string $body, array $headers): int
    {
        $this->requests[] = ['url' => $url, 'body' => $body, 'headers' => $headers];

        return 200;
    }
}

final class MessagingRecordingFcmSender implements FcmSender
{
    /**
     * @var list<array<string, mixed>>
     */
    public array $messages = [];

    public function __construct(private readonly int $status = 200)
    {
    }

    public function send(array $message): int
    {
        $this->messages[] = $message;

        return $this->status;
    }
}

final class MessagingTarget
{
    /**
     * @param array<string, mixed> $routes
     */
    public function __construct(private readonly array $routes)
    {
    }

    public function routeNotificationFor(string $channel): mixed
    {
        return $this->routes[$channel] ?? null;
    }
}

final class MessagingNotification extends Notification
{
    public function __construct(private readonly string $channel = 'whatsapp')
    {
    }

    public function via(mixed $notifiable): array
    {
        return [$this->channel];
    }

    public function toArray(mixed $notifiable): array
    {
        return [
            'title' => 'Judul',
            'message' => 'pesan teks',
            'student_id' => 7,
        ];
    }
}
