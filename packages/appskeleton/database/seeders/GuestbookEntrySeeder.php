<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\GuestbookEntry;
use SmileCore\Database\Seeder\Seeder;

final class GuestbookEntrySeeder extends Seeder
{
    public function run(): void
    {
        $entries = [
            ['name' => 'Budi', 'message' => 'Selamat datang di SmileCore.'],
            ['name' => 'Sari', 'message' => 'Contoh buku tamu yang datanya tersimpan di database.'],
        ];

        foreach ($entries as $entry) {
            GuestbookEntry::create($entry);
        }
    }
}
