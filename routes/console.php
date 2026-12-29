<?php

use App\Models\User;
use App\Services\Passwords;
use App\Services\Phone;
use Illuminate\Support\Facades\Artisan;

/*
 * Create or update an Obreros staff account.
 *   php artisan obrero:staff maria.admin --phone=09171234567 --role=super_admin
 * Roles: super_admin (everything), verifier (papers), safety (reports and bans).
 * Asks for the password, so run it in a terminal. With SMS codes on, staff with a number also need a code at login.
 */
Artisan::command('obrero:staff {username} {--phone=} {--role=verifier}', function (string $username) {
    $username = Passwords::normalizeUsername($username);
    $role = $this->option('role');
    $phone = $this->option('phone') ? Phone::normalize($this->option('phone')) : null;

    if (! preg_match('/^[a-z0-9._]{3,20}$/', $username) || ctype_digit($username)) {
        $this->error('Usernames are 3 to 20 small letters, numbers, dots or underscores, with at least one letter.');

        return 1;
    }
    if ($this->option('phone') && ! $phone) {
        $this->error('Type an 11-digit mobile number, like 09171234567.');

        return 1;
    }
    if (! in_array($role, ['super_admin', 'verifier', 'safety'], true)) {
        $this->error('Role must be super_admin, verifier or safety.');

        return 1;
    }

    $password = (string) $this->secret('Password for this staff account (at least 12 characters)');
    if (mb_strlen($password) < 12 || Passwords::isWeak($password, $username)) {
        $this->error('Use a password of at least 12 characters that is hard to guess.');

        return 1;
    }

    User::updateOrCreate(['username' => $username], array_filter([
        'phone' => $phone, 'password' => $password, 'role' => User::STAFF, 'staff_role' => $role, 'status' => 'active', 'consented_at' => now(),
    ]));

    $this->info("Staff account ready: {$username} ({$role}).");
})->purpose('Create or update an Obreros staff account');

/*
 * Turn an account that signed up on the website into a staff account.
 * The person keeps the password they chose at sign-up, so no password is typed on the server.
 *   php artisan obrero:promote juan.delacruz --role=super_admin   (username or mobile number)
 */
Artisan::command('obrero:promote {login} {--role=verifier} {--force : Also promote an account that already has a worker or employer profile}', function (string $login) {
    $role = $this->option('role');

    if (! in_array($role, ['super_admin', 'verifier', 'safety'], true)) {
        $this->error('Role must be super_admin, verifier or safety.');

        return 1;
    }

    $user = User::findByLogin($login);
    if (! $user) {
        $this->error('No account has that username or number. Sign up on the website first, then run this again.');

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

    $this->info(($user->username ?? $user->phone)." is now staff ({$role}). Log out and log in again to see the staff pages.");
})->purpose('Make an existing account Obreros staff');
