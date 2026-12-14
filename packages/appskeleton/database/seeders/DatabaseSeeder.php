<?php

declare(strict_types=1);

namespace Database\Seeders;

use SmileCore\Database\Seeder\Seeder;

final class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        (new GuestbookEntrySeeder())->run();
    }
}
