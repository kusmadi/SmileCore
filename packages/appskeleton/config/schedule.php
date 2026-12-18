<?php

declare(strict_types=1);

return [
    /*
     * Task yang dijalankan `php smile schedule:run` (pasang di cron tiap menit).
     * Setiap task: name unik, cron 5 field (menit jam tanggal bulan hari-minggu),
     * command string SmileCore, opsional timeout detik dan enabled.
     *
     * Contoh:
     * [
     *     'name' => 'queue',
     *     'cron' => '* * * * *',
     *     'command' => 'queue:work --max-jobs=100',
     * ],
     * [
     *     'name' => 'backup',
     *     'cron' => '30 3 * * *',
     *     'command' => 'db:backup --keep=14',
     * ],
     */
    'tasks' => [],
];
