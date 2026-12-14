<?php

declare(strict_types=1);

namespace SmileCore\Tests\Support\Database;

use SmileCore\Database\Seeder\Seeder;

final class TestUserSeeder extends Seeder
{
    public function run(): void
    {
        foreach ([['name' => 'Budi', 'email' => 'budi@example.test'], ['name' => 'Sari', 'email' => 'sari@example.test']] as $row) {
            TestUser::create($row + ['meta' => ['source' => 'seeder']]);
        }
    }
}
