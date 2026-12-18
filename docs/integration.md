# Event, Queue, dan Notifikasi

Lapisan integrasi PHASE 9: event in-process, antrean durable yang ramah shared hosting, dan
notifikasi multi-channel tanpa mengunci aplikasi pada satu vendor.

Keputusan terkait: [ADR-0012](architecture/adr/0012-api-integration-baseline.md).

## 1. Event

Event bersifat sinkron dan in-process. Kegagalan listener dilempar ke pemanggil, sehingga
transaksi/permintaan tahu ada masalah; gunakan queue bila efek samping boleh tertunda.

```php
use SmileCore\Event\Event;

final class StudentRegistered
{
    public function __construct(public readonly int $studentId)
    {
    }
}

Event::dispatch(new StudentRegistered(7));
```

Daftarkan listener di `config/event.php`:

```php
return [
    'listeners' => [
        App\Events\StudentRegistered::class => [
            App\Listeners\SendWelcomeEmail::class,          // __invoke
            App\Listeners\WriteAuditTrail::class . '@handle', // Kelas@method
            [App\Listeners\NotifyGuardian::class, 'handle'],  // array callable
        ],
        '*' => [App\Listeners\LogEveryEvent::class],           // semua event
    ],
    'subscribers' => [
        App\Listeners\StudentSubscriber::class,
    ],
];
```

- Listener diselesaikan lewat container saat dispatch, jadi boleh punya dependency
  konstruktor.
- Urutan: listener event tersebut sesuai urutan daftar, lalu listener `*`.
- Subscriber mengimplementasikan `SmileCore\Event\EventSubscriber` dan mendaftarkan
  beberapa listener sekaligus.
- Rekursi dibatasi 32 level; event yang memicu dirinya sendiri gagal dengan `SmileException`
  alih-alih menghabiskan memori.
- Discovery otomatis tidak dipakai: daftar eksplisit lebih mudah diaudit.

Untuk menguji tanpa provider, gunakan `Event::useDispatcher(new EventDispatcher())` dan
`Event::forget()` setelahnya.

## 2. Queue

Driver default `sync` menjalankan job langsung (tanpa tabel, tanpa worker). Untuk antrean
durable, pilih `database`:

```dotenv
QUEUE_CONNECTION=database
```

```bash
php smile migrate              # tabel jobs + failed_jobs
php smile make:job SendWelcomeEmail
php smile queue:work           # proses sampai antrean kosong, lalu keluar
php smile queue:work --once
php smile queue:work --queue=emails --max-jobs=50
php smile queue:failed
php smile queue:retry 12
php smile queue:retry --all
```

Job adalah kelas dengan `handle()`. `QueueableJob` menyediakan default 3 percobaan, jeda
retry 60 detik, dan queue `default`:

```php
use SmileCore\Queue\Queue;
use SmileCore\Queue\QueueableJob;

final class SendWelcomeEmail extends QueueableJob
{
    public function __construct(private readonly int $studentId)
    {
    }

    public function handle(): void
    {
        // resolve service/model di sini; jangan simpan koneksi di properti job.
    }

    public function queueName(): string
    {
        return 'emails';
    }

    public function maxAttempts(): int
    {
        return 5;
    }
}

Queue::push(new SendWelcomeEmail(7));
Queue::push(new SendWelcomeEmail(8), 'emails', 30); // delay 30 detik
```

### Cara kerja driver database

- `push()` menyimpan payload (base64 dari `serialize`) + `max_attempts` + `retry_after`.
- Worker mengambil satu baris dengan transaksi `SELECT ... FOR UPDATE SKIP LOCKED`, lalu
  menaikkan `attempts`. Dua worker tidak akan mengambil job yang sama.
- `SKIP LOCKED` butuh MariaDB 10.6+ atau MySQL 8.0+; driver memeriksa `select version()`
  dan server yang lebih lama mendapat pesan berisi versi minimum, bukan error SQL 1064.
- Job sukses dihapus. Job gagal dilepas kembali (`available_at = now + retry_after`) sampai
  `attempts >= max_attempts`, lalu dipindahkan ke `failed_jobs` beserta pesan exception.
- Reservasi yang lebih tua dari `stale_after` (default 300 detik) dianggap worker mati dan
  boleh diambil ulang.
- `queue:work` selalu berhenti sendiri; tidak butuh daemon. Cron setiap menit:

```cron
* * * * * cd /path/app && php smile queue:work --max-jobs=50 >> storage/logs/queue.log 2>&1
```

Exit code `queue:work`: `0` bila tidak ada kegagalan, `1` bila ada job gagal (agar cron
menandai masalah), `3`/`4` untuk masalah konfigurasi/database.

Payload job harus serializable: skalar, array, dan objek sederhana. Closure/resource tidak
bisa diantrekan dan akan gagal dengan pesan jelas saat `push()`.

## 3. Notifikasi

Satu notifikasi mendeskripsikan konten; channel memutuskan pengirimannya.

```php
use SmileCore\Notification\Notification;

final class StudentActivated extends Notification
{
    public function __construct(private readonly string $studentName)
    {
    }

    public function via(mixed $notifiable): array
    {
        return ['mail', 'database'];
    }

    public function toArray(mixed $notifiable): array
    {
        return [
            'subject' => 'Akun aktif',
            'message' => 'Akun siswa sudah aktif.',
            'name' => $this->studentName,
            'action_text' => 'Masuk',
            'action_url' => 'https://app.test/masuk',
        ];
    }
}
```

```php
use SmileCore\Notification\Notifier;

final class ActivateStudent
{
    public function __construct(private readonly Notifier $notifier)
    {
    }

    public function handle(object $student): void
    {
        $this->notifier->send($student, new StudentActivated($student->name));
    }
}
```

Penerima boleh berupa objek dengan `getKey()` (model) dan `toArray()`, array
`['email' => ...]`, atau string email. Untuk tujuan per channel, implementasikan
`routeNotificationFor(string $channel)`.

### Channel bawaan

| Channel | Perilaku |
|---|---|
| `mail` | `MailMessage` (subject, baris, aksi). Transport: `log` (default), `mail` (`mail()`), `array` (test) |
| `database` | Baris di tabel `notifications`, ter-scope per tipe + id penerima |
| `webhook` | POST JSON, tanda tangan HMAC-SHA256 opsional |
| `fcm` | Firebase Cloud Messaging HTTP v1; token perangkat dari `routeNotificationFor('fcm')` |
| `whatsapp` | WhatsApp Cloud API (Meta) teks; nomor dari `routeNotificationFor('whatsapp')` |

Konfigurasi ada di `config/notification.php`. Transpor email `log` menulis ke
`storage/logs/mail.log`; tidak ada email yang keluar sampai Anda memilih `mail` atau
memasang adapter SMTP sendiri. Tautan reset password dan verifikasi email dari paket
auth juga memakai mailer ini, bukan file terpisah:

```php
use SmileCore\Notification\Mailer;
use SmileCore\Notification\MailMessage;

final class SmtpMailer implements Mailer
{
    public function send(string $to, MailMessage $message): void
    {
        // PHPMailer/Symfony Mailer/API provider milik aplikasi.
    }
}
```

Daftarkan pengganti lewat container aplikasi (`Mailer::class`), bukan dengan mengubah core.

### Notifikasi database

```php
use SmileCore\Notification\DatabaseNotificationStore;

$store = $container->get(DatabaseNotificationStore::class);

$store->forNotifiable($user, unreadOnly: true, limit: 20);
$store->unreadCount($user);
$store->markAsRead($id, $user);
$store->markAllAsRead($user);
```

Semua query menyertakan tipe + id penerima, jadi pengguna tidak bisa membaca atau menandai
notifikasi milik pengguna lain. Tabel `notifications` dibuat oleh migration skeleton.

### Webhook

URL diambil dari `routeNotificationFor('webhook')`. Payload:

```json
{ "type": "App\\Notifications\\StudentActivated", "timestamp": 1764..., "data": { "...": "..." } }
```

Bila `notification.channels.webhook.secret` diisi, header
`X-Smile-Signature: t=<ts>,v1=<hmac>` dikirim; verifikasi dengan
`hash_hmac('sha256', $ts . '.' . $body, $secret)` dan tolak timestamp lama.

Pengirim memakai stream PHP (tanpa cURL), hanya POST, tidak mengikuti redirect, dan menolak
host loopback/privat kecuali `allow_private`. DNS rebinding tetap mungkin; jangan arahkan
webhook ke URL yang tidak dipercaya dan selalu verifikasi tanda tangan.

### FCM dan WhatsApp

Aktifkan channel di `config/notification.php` dan isi kredensial lewat `.env`:

```dotenv
FCM_PROJECT_ID=proyek-firebase
FCM_SERVICE_ACCOUNT=storage/app/firebase-service-account.json
WHATSAPP_PHONE_NUMBER_ID=1234567890
WHATSAPP_TOKEN=token-cloud-api
WHATSAPP_API_VERSION=v20.0
```

- `fcm` memakai HTTP v1 dengan service account Google: `GoogleFcmSender` membuat JWT RS256,
  menukar token OAuth ke `token_uri`, lalu mengirim ke
  `https://fcm.googleapis.com/v1/projects/<project>/messages:send`. Service account JSON
  disimpan di luar `public/`; path relatif dihitung dari akar proyek. `Notification`
  menyediakan `toFcm()` (judul, isi, data string) dan penerima mengembalikan token perangkat
  dari `routeNotificationFor('fcm')` (string atau `['token' => ...]`).
- `whatsapp` memanggil `https://graph.facebook.com/<versi>/<phone_number_id>/messages`
  dengan `Authorization: Bearer <token>`. Isi teks diambil dari `Notification::toWhatsApp()`
  (default `message`/`subject` di `toArray()`); nomor dari `routeNotificationFor('whatsapp')`
  (string atau `['to' => ...]`) dinormalisasi menjadi digit. Non-2xx menghasilkan
  `SmileException`. Pengiriman memakai `WebhookSender` yang sama (stream PHP, tanpa cURL).
- `FcmSender` adalah batas antarmuka; test memakai pengganti tanpa jaringan. Bila
  kredensial belum diisi, pengiriman gagal dengan pesan konfigurasi yang jelas.

### Channel kustom (Slack, ...)

```php
// config/notification.php
'slack' => ['class' => App\Notifications\SlackChannel::class],
```

Kelas tersebut mengimplementasikan `NotificationChannel` (`name()`, `send()`), diselesaikan
lewat container, dan boleh membawa dependency sendiri. Tidak ada vendor yang dikunci di core.

## 4. Integrasi Svelte

`@smilecore/aurora` mengekspor client API tipis di atas `fetch`:

```svelte
<script lang="ts">
  import { createApiClient, ApiClientError } from '@smilecore/aurora';

  const api = createApiClient({
    baseUrl: '/api/v1',
    csrf: () => document.querySelector<HTMLMetaElement>('meta[name="csrf-token"]')?.content,
  });

  let students: Array<{ id: number; name: string }> = [];

  async function load() {
    const result = await api.get<{ data: Array<{ id: number; name: string }> }>('/students', {
      query: { page: 1, sort: '-created_at', q: 'budi' },
    });
    students = result.data;
  }
</script>
```

`createApiClient` mengirim `Accept: application/json`, cookie same-origin, dan
`X-CSRF-TOKEN` untuk method non-GET. Error dilempar sebagai `ApiClientError` berisi
`status`, `code`, `details`, dan `requestId`; 204 mengembalikan `undefined`. Timeout default
15 detik dan bisa diubah lewat `timeoutMs` atau `signal`.

Untuk frontend terpisah, berikan `token` (string atau fungsi yang dipanggil per request).
Client lalu mengirim `Authorization: Bearer ...`, memakai `credentials: 'omit'`, dan tidak
mengirim CSRF:

```ts
import { ApiClientError, createApiClient } from '@smilecore/aurora';

const api = createApiClient({
  baseUrl: 'https://api.example.test/api/v1',
  // Fungsi dipanggil per request, jadi token hasil rotasi langsung terpakai.
  token: () => sessionStorage.getItem('api_token'),
});

try {
  const me = await api.get<{ data: { id: number } }>('/me');
} catch (error) {
  if (error instanceof ApiClientError) {
    // 401: token tidak ada/dicabut/kedaluwarsa → minta pengguna membuat token baru.
    // 403: ability token tidak mencukupi → tampilkan pesan atau minta token lain.
    // 429: kuota token habis (throttle.api) → tunggu lalu ulangi.
  }
}
```

Buat token di server: `php smile api:token <email> --abilities=students.read --days=90`
(detail: [api.md](api.md) bagian 7).

## 5. Batasan

- Tidak ada worker daemon; `queue:work` dan task terjadwal dijalankan lewat cron. Scheduler
  `schedule:run` membaca task dari `config/schedule.php` (lihat [CLI](cli.md)); belum ada
  jadwal berbasis closure di config.
- Queue hanya MySQL/MariaDB (sama dengan dukungan database v1); belum ada driver queue Redis.
  Cache Redis (`CACHE_DRIVER=redis` / store `redis`, koneksi TCP RESP murni PHP) dan disk
  S3-compatible (`driver=s3`, SigV4 murni PHP) tersedia; keduanya butuh layanan eksternal
  nyata untuk produksi.
- Email hanya `log`, `mail()`, dan `array`; SMTP/API provider adalah adapter aplikasi.
- FCM membutuhkan service account Google; WhatsApp membutuhkan kredensial Cloud API Meta.
- Webhook tidak retry otomatis; bungkus pengiriman dalam job queue bila butuh retry.
- Panel admin masih SPA tanpa SSR (batasan PHASE 8).
