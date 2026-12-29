<?php

namespace Database\Factories;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<User> */
class UserFactory extends Factory
{
    /** Every factory and demo account uses this password. */
    public const PASSWORD = 'kape mangga 482913';

    public function definition(): array
    {
        return [
            'username' => 'user'.fake()->unique()->numerify('######'),
            'phone' => '09'.fake()->unique()->numerify('#########'),
            'password' => self::PASSWORD,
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

    /** An account with no mobile number at all. */
    public function noPhone(): static
    {
        return $this->state(['phone' => null]);
    }
}
