<?php

namespace Database\Factories;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<User> */
class UserFactory extends Factory
{
    public function definition(): array
    {
        return [
            'phone' => '09'.fake()->unique()->numerify('#########'),
            'pin' => '482913',
            'role' => User::WORKER,
            'status' => 'active',
            'consented_at' => now(),
        ];
    }

    public function employer(): static
    {
        return $this->state(['role' => User::EMPLOYER]);
    }

    public function staff(string $staffRole = 'super_admin'): static
    {
        return $this->state(['role' => User::STAFF, 'staff_role' => $staffRole]);
    }
}
