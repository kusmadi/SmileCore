<?php

declare(strict_types=1);

namespace Database\Factories;

use SmileCore\Database\Factory\Factory;

final class GuestbookEntryFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => 'Tamu ' . bin2hex(random_bytes(3)),
            'message' => 'Pesan contoh ' . bin2hex(random_bytes(4)),
        ];
    }
}
