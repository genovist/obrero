<?php

namespace Database\Factories;

use App\Models\Barangay;
use App\Models\User;
use App\Services\Agreements;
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
            'agreed_version' => Agreements::version(),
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

    /** City or barangay staff, activated from an emailed link. */
    public function lgu(string $staffRole, Barangay $barangay): static
    {
        return $this->staff($staffRole)->noPhone()->state([
            'name' => 'Maria Santos', 'position' => $staffRole === User::BARANGAY ? 'Barangay Secretary' : 'PESO Manager',
            'email' => fake()->unique()->userName().'@victoriascity.gov.ph', 'email_verified_at' => now(),
            'city_id' => $barangay->city_id, 'barangay_id' => $staffRole === User::BARANGAY ? $barangay->id : null,
        ]);
    }

    /** An account with no mobile number at all. */
    public function noPhone(): static
    {
        return $this->state(['phone' => null]);
    }
}
