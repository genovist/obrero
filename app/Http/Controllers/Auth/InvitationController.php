<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\StaffInvitation;
use App\Models\User;
use App\Services\Agreements;
use App\Services\Login;
use App\Services\Onboarding;
use App\Services\Passwords;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

/** The emailed link for LGU staff: activate the account, or set a new password. Opening the link proves the email address. */
class InvitationController extends Controller
{
    public function show(string $token)
    {
        $invitation = StaffInvitation::findOpen($token);

        return $invitation
            ? response()->view('auth.invitation', ['invitation' => $invitation->load('city', 'barangay', 'user'), 'token' => $token])
                ->header('Referrer-Policy', 'no-referrer')
            : response()->view('auth.invitation-closed', [], 410);
    }

    public function accept(Request $request, string $token, Login $login)
    {
        $invitation = StaffInvitation::findOpen($token);
        if (! $invitation) {
            return response()->view('auth.invitation-closed', [], 410);
        }
        $existing = $invitation->user;

        $request->merge(['username' => Passwords::normalizeUsername($request->input('username'))]);
        $request->validate(
            ($existing ? [] : ['username' => Passwords::usernameRules()]) + [
                'password' => array_merge(Passwords::rules(), ['min:12']),
                'terms' => 'accepted',
                'consent' => 'accepted',
                'confidential' => 'accepted',
            ],
            ['password.min' => 'Staff passwords need at least 12 characters.', '*.accepted' => 'Tick all three boxes to continue.']
                + Passwords::messages() + Passwords::usernameMessages(),
        );
        if (Passwords::isWeak($request->input('password'), $existing?->username ?? $request->input('username'))) {
            return back()->withInput($request->only('username'))->withErrors(['password' => 'That password is too easy to guess. Try three or four words you will remember.']);
        }

        $user = DB::transaction(function () use ($request, $invitation, $existing) {
            // Claim the link first, so two clicks can't make two accounts.
            if (! StaffInvitation::open()->whereKey($invitation->id)->update(['accepted_at' => now()])) {
                return null;
            }

            $user = $existing ?? new User(['username' => $request->input('username')]);
            if (! $existing) {
                $user->forceFill([
                    'role' => User::STAFF, 'staff_role' => $invitation->staff_role, 'status' => 'active',
                    'name' => $invitation->name, 'position' => $invitation->position, 'email' => $invitation->email,
                    'city_id' => $invitation->city_id, 'barangay_id' => $invitation->barangay_id,
                ]);
            }
            $user->forceFill([
                'password' => $request->input('password'), 'password_must_change' => false, 'remember_token' => null,
                'email_verified_at' => now(), 'last_login_at' => now(),
            ])->save();
            if ($existing) {
                $user->endSessions();
                $user->passkeys()->delete(); // every phone must be set up for face login again
            }
            $invitation->forceFill(['user_id' => $user->id, 'accepted_at' => now()])->save();
            Agreements::record($user);

            return $user;
        });
        if (! $user) {
            return response()->view('auth.invitation-closed', [], 410);
        }

        Auth::logout();
        $request->session()->invalidate();
        $login->finish($request, $user);

        return redirect(Onboarding::next($user))->with('status', $existing ? 'Your new password is saved.' : 'Your account is active. Welcome to Obreros.');
    }
}
