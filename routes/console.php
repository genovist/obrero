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

    $this->info("Staff account ready: {$normalized} ({$role}). Every login also needs an SMS code when SMS_CODES is on.");
})->purpose('Create or update an Obrero staff account');

/*
 * Turn an account that signed up on the website into a staff account.
 * The person keeps the PIN they chose at sign-up, so no PIN is typed on the server.
 *   php artisan obrero:promote 09171234567 --role=super_admin
 */
Artisan::command('obrero:promote {phone} {--role=verifier} {--force : Also promote an account that already has a worker or employer profile}', function (string $phone) {
    $normalized = Phone::normalize($phone);
    $role = $this->option('role');

    if (! in_array($role, ['super_admin', 'verifier', 'safety'], true)) {
        $this->error('Role must be super_admin, verifier or safety.');

        return 1;
    }

    $user = $normalized ? User::where('phone', $normalized)->first() : null;
    if (! $user) {
        $this->error('No account uses that number. Sign up on the website first, then run this again.');

        return 1;
    }
    if ($user->status !== 'active') {
        $this->error("This account is {$user->status}. It cannot become staff.");

        return 1;
    }
    if (! $user->isStaff() && $user->profile() && ! $this->option('force')) {
        $this->error('This account already has a worker or employer profile. Staff accounts should be separate. Use --force to promote it anyway.');

        return 1;
    }

    $user->forceFill(['role' => User::STAFF, 'staff_role' => $role])->save();

    $this->info("{$normalized} is now staff ({$role}). Log out and log in again to see the staff pages.");
})->purpose('Make an existing account Obrero staff');
