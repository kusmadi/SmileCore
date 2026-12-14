<?php

declare(strict_types=1);

return [
    /*
     * Daftar listener per event. Nilai berupa daftar; setiap entri boleh berupa
     * nama kelas invokable, "Kelas@method", atau [Kelas::class, 'method'].
     *
     * Contoh:
     *   App\Events\StudentRegistered::class => [
     *       App\Listeners\SendWelcomeEmail::class,
     *   ],
     */
    'listeners' => [
        // '*' => [App\Listeners\LogEveryEvent::class],
    ],

    /*
     * Subscriber adalah kelas yang mendaftarkan beberapa listener sekaligus
     * (mengimplementasikan SmileCore\Event\EventSubscriber).
     */
    'subscribers' => [],
];
