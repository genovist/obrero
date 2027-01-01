<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\Passwords;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;

/** Forgot your password: use the recovery code from sign-up. It works once, then a new one is shown. */
class RecoveryController extends Controller
{
    public function show()
    {
        return view('auth.recover');
    }

    public function recover(Request $request)
    {
        $request->validate([
            'login' => 'required|string|max:40',
            'code' => 'required|string|max:20',
            'password' => Passwords::rules(),
        ], Passwords::messages());

        $user = User::findByLogin($request->input('login'));
        $code = Passwords::normalizeCode($request->input('code'));

        if (! $user || ! $user->recovery_code || ! Hash::check($code, $user->recovery_code)) {
            return back()->withInput($request->only('login'))->withErrors(['code' => 'The username or recovery code is wrong.']);
        }
        if ($user->status !== 'active' || $user->isStaff()) {
            return back()->withErrors(['login' => 'Call the Obreros safety team for help with this account.']);
        }
        if (Passwords::isWeak($request->input('password'), $user->username)) {
            return back()->withInput($request->only('login', 'code'))->withErrors(['password' => 'That password is too easy to guess. Pick another.']);
        }

        $newCode = Passwords::makeRecoveryCode();
        $user->forceFill([
            'password' => $request->input('password'),
            'password_must_change' => false,
            'recovery_code' => Passwords::normalizeCode($newCode),
            'remember_token' => null,
        ])->save();

        // Whoever had the old password may have set up their own phone, so face login starts over.
        $hadFace = $user->passkeys()->delete() > 0;
        $user->tokens()->delete(); // and the app logs in again

        Auth::login($user);
        $request->session()->regenerate();
        $request->session()->passwordConfirmed();
        if ($hadFace) {
            $request->session()->put('face_next', route('home'));
        }

        return redirect()->route('recovery.show')
            ->with('recovery_code', $newCode)
            ->with('recovery_next', route($hadFace ? 'face.edit' : 'home'))
            ->with('status', 'Your new password is saved. Your old recovery code no longer works.');
    }
}
