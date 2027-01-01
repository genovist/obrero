<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\Agreements;
use App\Services\Login;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

/**
 * Log in and out of the mobile app. A login gives one phone its own token.
 * Workers and employers only: staff work, with ID photos and SMS codes, stays on the website.
 */
class TokenController extends Controller
{
    /** Days until a phone must log in again. */
    private const DAYS = 90;

    public function __construct(private Login $login) {}

    public function store(Request $request)
    {
        $data = $request->validate([
            'login' => 'required|string|max:40',
            'password' => 'required|string|max:72',
            'device' => 'required|string|max:60',
        ]);

        $user = $this->login->check($data['login'], $data['password']);
        if (! $user) {
            throw ValidationException::withMessages(['password' => 'The username or password is wrong.']);
        }
        $this->refuseUnlessAllowed($user);
        abort_if($user->password_must_change, 403, 'Choose a new password on the Obreros website first.');

        $token = $user->createToken($data['device'], ['*'], now()->addDays(self::DAYS));
        $user->forceFill(['last_login_at' => now()])->save();

        return response()->json(['data' => [
            'token' => $token->plainTextToken,
            'expires_at' => $token->accessToken->expires_at,
            'user' => $this->account($user),
        ]], 201);
    }

    public function me(Request $request)
    {
        $this->refuseUnlessAllowed($request->user());

        return ['data' => $this->account($request->user())];
    }

    /** Log out this phone only. Always allowed, even for a suspended account. */
    public function destroy(Request $request)
    {
        $request->user()->currentAccessToken()->delete();

        return response()->noContent();
    }

    private function refuseUnlessAllowed(User $user): void
    {
        if ($why = $this->login->refusal($user)) {
            abort(403, $why);
        }
        abort_if($user->isStaff(), 403, 'Staff accounts work on the Obreros website only.');
    }

    /** The person's own account, as they may see it. `verification` is null until they fill in a profile. */
    private function account(User $user): array
    {
        return [
            'id' => $user->id,
            'username' => $user->username,
            'role' => $user->role,
            'name' => $user->profile()?->fullName(),
            'verification' => $user->profile()?->status,
            'must_accept_terms' => Agreements::needed($user),
        ];
    }
}
