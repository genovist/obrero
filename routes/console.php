<?php

use App\Models\User;
use App\Services\Phone;
use Illuminate\Support\Facades\Artisan;

/*
 * Create or update an Obrero staff account.
 *   php artisan obrero:staff 09171234567 --role=super_admin
 * Roles: super_admin (everything), verifier (papers), safety (reports and bans).
 */
Artisan::command('obrero:staff {phone} {--role=verifier}', function (string $phone) {
    $normalized = Phone::normalize($phone);
    $role = $this->option('role');

    if (! $normalized) {
        $this->error('Type an 11-digit mobile number, like 09171234567.');

        return 1;
    }
    if (! in_array($role, ['super_admin', 'verifier', 'safety'], true)) {
        $this->error('Role must be super_admin, verifier or safety.');

        return 1;
    }

    $pin = $this->secret('6-digit PIN for this staff account');
    if (! preg_match('/^\d{6}$/', (string) $pin)) {
        $this->error('The PIN must be exactly 6 numbers.');

        return 1;
    }

    User::updateOrCreate(['phone' => $normalized], [
        'pin' => $pin, 'role' => User::STAFF, 'staff_role' => $role, 'status' => 'active', 'consented_at' => now(),
    ]);

    $this->info("Staff account ready: {$normalized} ({$role}). Every login also needs an SMS code.");
})->purpose('Create or update an Obrero staff account');
