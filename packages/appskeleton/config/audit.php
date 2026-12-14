<?php

declare(strict_types=1);

return [
    /*
     * 'file' menulis JSON-lines ke storage/logs/audit.log (0600).
     * 'database' membutuhkan tabel audit_logs; skemanya ada di docs/security.md.
     */
    'driver' => env('AUDIT_DRIVER', 'file'),

    'path' => 'storage/logs/audit.log',

    'table' => 'audit_logs',

    /*
     * Key metadata yang nilainya selalu disamarkan menjadi [redacted].
     */
    'redact' => [
        'password',
        'passwd',
        'secret',
        'token',
        'api_key',
        'apikey',
        'authorization',
        'cookie',
        'session',
        'csrf',
        'private_key',
        'credit_card',
    ],
];
