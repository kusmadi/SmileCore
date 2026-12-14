<?php

declare(strict_types=1);

namespace SmileCore\Tests\Unit\Notification;

use PHPUnit\Framework\TestCase;
use SmileCore\Container\Container;
use SmileCore\Exception\ConfigurationException;
use SmileCore\Notification\ArrayMailer;
use SmileCore\Notification\MailMessage;
use SmileCore\Notification\Notification;
use SmileCore\Notification\NotificationManager;
use SmileCore\Notification\NotificationStore;
use SmileCore\Notification\Notifier;
use SmileCore\Notification\WebhookSender;

final class NotificationTest extends TestCase
{
    public function testDeliversThroughMailAndDatabaseChannels(): void
    {
        $mailer = new ArrayMailer();
        $store = new RecordingStore();
        $notifier = $this->notifier($mailer, $store, new RecordingWebhookSender());

        $notifiable = new class () {
            public function getKey(): int
            {
                return 42;
            }

            public function routeNotificationFor(string $channel): mixed
            {
                return $channel === 'mail' ? 'budi@example.test' : null;
            }
        };

        $notification = new class () extends Notification {
            public function via(mixed $notifiable): array
            {
                return ['mail', 'database'];
            }

            public function toArray(mixed $notifiable): array
            {
                return [
                    'subject' => 'Selamat datang',
                    'message' => 'Akun Anda aktif.',
                    'action_text' => 'Buka',
                    'action_url' => 'https://app.test/masuk',
                    'name' => 'Budi',
                ];
            }
        };

        $sent = $notifier->send($notifiable, $notification);

        self::assertSame(['mail', 'database'], $sent);
        self::assertCount(1, $mailer->messages());
        self::assertSame('budi@example.test', $mailer->messages()[0]['to']);
        self::assertSame('Selamat datang', $mailer->messages()[0]['message']->subject);
        self::assertStringContainsString('Name: Budi', $mailer->messages()[0]['message']->body());
        self::assertStringContainsString('Buka: https://app.test/masuk', $mailer->messages()[0]['message']->body());

        self::assertCount(1, $store->records);
        self::assertSame('Selamat datang', $store->records[0]['data']['subject']);
        self::assertSame('42', $store->records[0]['id']);
    }

    public function testWebhookIsSignedAndJsonEncoded(): void
    {
        $sender = new RecordingWebhookSender();
        $notifier = $this->notifier(new ArrayMailer(), new RecordingStore(), $sender);

        $notifiable = new class () {
            public function routeNotificationFor(string $channel): mixed
            {
                return $channel === 'webhook' ? 'https://hooks.example.test/smile' : null;
            }
        };

        $notification = new class () extends Notification {
            public function via(mixed $notifiable): array
            {
                return ['webhook'];
            }

            public function toWebhook(mixed $notifiable): array
            {
                return ['student_id' => 7];
            }
        };

        $notifier->send($notifiable, $notification);

        self::assertCount(1, $sender->requests);
        self::assertSame('https://hooks.example.test/smile', $sender->requests[0]['url']);

        $body = json_decode($sender->requests[0]['body'], true, 512, JSON_THROW_ON_ERROR);
        self::assertSame(['student_id' => 7], $body['data']);
        self::assertSame($notification->type(), $body['type']);

        $signature = $sender->requests[0]['headers']['X-Smile-Signature'] ?? '';
        self::assertMatchesRegularExpression('/^t=\d+,v1=[a-f0-9]{64}$/', $signature);

        self::assertSame(1, preg_match('/^t=(\d+),v1=(.+)$/', $signature, $matches));
        $expected = hash_hmac('sha256', $matches[1] . '.' . $sender->requests[0]['body'], 'rahasia');
        self::assertSame($expected, $matches[2]);
    }

    public function testUnknownChannelFailsWithConfigurationError(): void
    {
        $notifier = $this->notifier(new ArrayMailer(), new RecordingStore(), new RecordingWebhookSender());

        $notification = new class () extends Notification {
            public function via(mixed $notifiable): array
            {
                return ['telegram'];
            }
        };

        $this->expectException(ConfigurationException::class);

        $notifier->send(['email' => 'a@example.test'], $notification);
    }

    public function testMailMessageRendersLinesAndAction(): void
    {
        $message = new MailMessage('Judul', ['Baris satu', 'Baris dua'], 'Buka', 'https://app.test');

        self::assertSame("Baris satu\nBaris dua\nBuka: https://app.test", $message->body());
    }

    private function notifier(ArrayMailer $mailer, RecordingStore $store, RecordingWebhookSender $sender): Notifier
    {
        return new Notifier(new NotificationManager([
            'mail' => ['driver' => 'mail'],
            'database' => ['driver' => 'database'],
            'webhook' => ['driver' => 'webhook', 'secret' => 'rahasia'],
        ], new Container(), $mailer, $store, $sender));
    }
}

final class RecordingStore implements NotificationStore
{
    /**
     * @var list<array{id: string, notification: Notification, data: array<string, mixed>}>
     */
    public array $records = [];

    public function create(mixed $notifiable, Notification $notification, array $data): string
    {
        $this->records[] = ['id' => '42', 'notification' => $notification, 'data' => $data];

        return '42';
    }
}

final class RecordingWebhookSender implements WebhookSender
{
    /**
     * @var list<array{url: string, body: string, headers: array<string, string>}>
     */
    public array $requests = [];

    public function post(string $url, string $body, array $headers): int
    {
        $this->requests[] = ['url' => $url, 'body' => $body, 'headers' => $headers];

        return 202;
    }
}
