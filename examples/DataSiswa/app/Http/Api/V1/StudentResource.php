<?php

declare(strict_types=1);

namespace App\Http\Api\V1;

/**
 * Bentuk JSON satu siswa. Ubah di sini bila kontrak API perlu berbeda dari kolom tabel.
 */
final class StudentResource
{
    /**
     * @param array<string, mixed> $row
     *
     * @return array<string, mixed>
     */
    public static function make(array $row): array
    {
        return [
            'id' => (int) ($row['id'] ?? 0),
            'nis' => $row['nis'] ?? null,
            'name' => $row['name'] ?? null,
            'gender' => $row['gender'] ?? null,
            'class_room' => $row['class_room'] ?? null,
            'birth_date' => $row['birth_date'] ?? null,
            'phone' => $row['phone'] ?? null,
            'address' => $row['address'] ?? null,
            'status' => $row['status'] ?? null,
        ];
    }

    /**
     * @param list<array<string, mixed>> $rows
     *
     * @return list<array<string, mixed>>
     */
    public static function collection(array $rows): array
    {
        return array_map(static fn (array $row): array => self::make($row), $rows);
    }
}
