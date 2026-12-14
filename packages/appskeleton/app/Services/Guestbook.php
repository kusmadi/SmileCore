<?php

declare(strict_types=1);

namespace App\Services;

use App\Exceptions\ValidationException;
use App\Models\GuestbookEntry;

/**
 * Buku tamu berbasis database.
 *
 * Controller dan view tidak berubah: service tetap mengembalikan array biasa.
 */
final class Guestbook
{
    /**
     * @return list<array<string, mixed>>
     */
    public function all(): array
    {
        return GuestbookEntry::query()->orderBy('id', 'desc')->get()->toArray();
    }

    /**
     * @return array<string, mixed>
     *
     * @throws ValidationException
     */
    public function add(string $name, string $message): array
    {
        $name = trim($name);
        $message = trim($message);

        $errors = [];

        if (mb_strlen($name) < 2) {
            $errors['name'] = 'Nama minimal 2 karakter.';
        }

        if (mb_strlen($name) > 80) {
            $errors['name'] = 'Nama maksimal 80 karakter.';
        }

        if (mb_strlen($message) < 5) {
            $errors['message'] = 'Pesan minimal 5 karakter.';
        }

        if (mb_strlen($message) > 500) {
            $errors['message'] = 'Pesan maksimal 500 karakter.';
        }

        if ($errors !== []) {
            throw new ValidationException($errors);
        }

        return GuestbookEntry::create(['name' => $name, 'message' => $message])->toArray();
    }

    public function delete(string $id): bool
    {
        if (preg_match('/^[0-9]+$/', $id) !== 1) {
            return false;
        }

        return GuestbookEntry::query()->where('id', (int) $id)->delete() > 0;
    }
}
