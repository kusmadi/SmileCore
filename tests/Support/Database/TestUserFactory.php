<?php

declare(strict_types=1);

namespace SmileCore\Tests\Support\Database;

use SmileCore\Database\Factory\Factory;

final class TestUserFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $token = bin2hex(random_bytes(4));

        return [
            'name' => 'User ' . $token,
            'email' => $token . '@example.test',
            'active' => 1,
            'meta' => '{}',
        ];
    }
}
