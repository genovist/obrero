<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;

/** The rules for who may log in, shared by password login, face login and the app. */
class Login
{
    /** The account for this username (or number) and password, or null when either is wrong. */
    public function check(string $login, string $password): ?User
    {
        $user = User::findByLogin($login);

        return $user && Hash::check($password, $user->password) ? $user : null;
    }

    /** Why this account may not log in at all, or null when it may. */
    public function refusal(User $user): ?string
    {
        return $user->status === 'active' ? null : 'This account is suspended. Call the Obreros safety team for help.';
    }

    /** After a password, staff with a number also need an SMS code, when codes are on. Face login already proves the phone. */
    public function needsStaffCode(User $user): bool
    {
        return $user->isStaff() && $user->hasPhone() && config('services.sms.codes');
    }

    /** Sign the person in on the website. Call refusal() first. */
    public function finish(Request $request, User $user): void
    {
        Auth::login($user, true);
        $request->session()->regenerate();
        $request->session()->passwordConfirmed();
        $user->forceFill(['last_login_at' => now()])->save();
    }

    /** True for 10 minutes after the person logged in or typed their password again. */
    public function justProved(Request $request): bool
    {
        return now()->unix() - (int) $request->session()->get('auth.password_confirmed_at', 0) < 600;
    }

    /** Where to go after logging in. */
    public function destination(User $user): string
    {
        return $user->password_must_change ? route('password.edit') : redirect()->intended(route('home'))->getTargetUrl();
    }
}
