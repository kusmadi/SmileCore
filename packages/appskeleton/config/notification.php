<?php

declare(strict_types=1);

return [
    /*
     * Channel notifikasi. Channel bawaan: mail, database, webhook, fcm, whatsapp.
     * Channel lain cukup menambahkan kelas yang mengimplementasikan
     * SmileCore\Notification\NotificationChannel:
     *
     *   'slack' => ['class' => App\Notifications\SlackChannel::class],
     */
    'channels' => [
        'mail' => [
            // "log" menulis ke file (default aman), "mail" memakai mail(),
            // "array" menyimpan di memori untuk test.
            'transport' => env('MAIL_TRANSPORT', 'log'),
            'path' => 'storage/logs/mail.log',
            'from' => env('MAIL_FROM', 'no-reply@localhost'),
            'from_name' => env('MAIL_FROM_NAME', 'SmileCore'),
        ],
        'database' => [
            'driver' => 'database',
            'table' => 'notifications',
        ],
        'webhook' => [
            'driver' => 'webhook',
            'timeout' => 5,
            'secret' => env('WEBHOOK_SECRET', ''),
            // Hanya untuk pengembangan lokal; jangan aktifkan di produksi.
            'allow_private' => false,
        ],
        'fcm' => [
            'driver' => 'fcm',
            'project_id' => env('FCM_PROJECT_ID', ''),
            // Path file JSON service account Firebase, sebaiknya di luar public/.
            'service_account' => env('FCM_SERVICE_ACCOUNT', ''),
            'timeout' => 10,
        ],
        'whatsapp' => [
            'driver' => 'whatsapp',
            'phone_number_id' => env('WHATSAPP_PHONE_NUMBER_ID', ''),
            'token' => env('WHATSAPP_TOKEN', ''),
            'api_version' => env('WHATSAPP_API_VERSION', 'v20.0'),
        ],
    ],
];
