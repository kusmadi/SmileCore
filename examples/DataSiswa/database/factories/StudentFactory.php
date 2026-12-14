<?php

declare(strict_types=1);

namespace Database\Factories;

use SmileCore\Database\Factory\Factory;

final class StudentFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'nis' => 'Contoh Nis ' . bin2hex(random_bytes(3)),
            'name' => 'Contoh Name ' . bin2hex(random_bytes(3)),
            'gender' => 'L',
            'class_room' => 'Contoh Class Room ' . bin2hex(random_bytes(3)),
            'birth_date' => gmdate('Y-m-d', random_int(0, 31536000) + time()),
            'phone' => 'Contoh Phone ' . bin2hex(random_bytes(3)),
            'address' => 'Contoh Address ' . bin2hex(random_bytes(3)),
            'status' => 'active',
        ];
    }
}
