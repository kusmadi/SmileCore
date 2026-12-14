<?php

declare(strict_types=1);

return [
    'driver' => env('AUDIT_DRIVER', 'file'),
    'path' => 'storage/logs/audit.log',
    'table' => 'audit_logs',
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
