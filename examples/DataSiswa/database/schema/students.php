<?php

declare(strict_types=1);

/**
 * Sumber tunggal field Data Siswa: dipakai generator untuk model, migration,
 * validasi, form, dan API. Ubah di sini lalu jalankan ulang `php smile bake`
 * (file yang sudah ada tidak pernah ditimpa tanpa --force).
 */
return [
    'table' => 'students',
    'model' => 'Student',
    'fields' => [
        'nis' => ['type' => 'string', 'length' => 20, 'unique' => true],
        'name' => ['type' => 'string', 'length' => 120, 'index' => true],
        'gender' => ['type' => 'enum', 'values' => ['L', 'P'], 'default' => 'L'],
        'class_room' => ['type' => 'string', 'length' => 20, 'index' => true],
        'birth_date' => ['type' => 'date', 'nullable' => true],
        'phone' => ['type' => 'string', 'length' => 30, 'nullable' => true],
        'address' => ['type' => 'text', 'nullable' => true],
        'status' => ['type' => 'enum', 'values' => ['active', 'inactive', 'graduated'], 'default' => 'active'],
    ],
];
