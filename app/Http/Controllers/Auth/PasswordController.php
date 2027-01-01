<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Services\Passwords;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

/** Change your password, see a new recovery code. A change is required after staff gave a temporary password. */
class PasswordController extends Controller
{
    public function edit(Request $request)
    {
        return view('auth.password-change', ['forced' => $request->user()->password_must_change]);
    }

    public function update(Request $request)
    {
        $user = $request->user();

        $request->validate(['current_password' => 'required|string', 'password' => Passwords::rules()], Passwords::messages());

        if (! Hash::check($request->input('current_password'), $user->password)) {
            return back()->withErrors(['current_password' => 'That is not your current password.']);
        }
        if (Passwords::isWeak($request->input('password'), $user->username) || $request->input('password') === $request->input('current_password')) {
            return back()->withErrors(['password' => 'Pick a new password that is hard to guess.']);
        }

        $forced = $user->password_must_change;
        $user->forceFill(['password' => $request->input('password'), 'password_must_change' => false])->save();
        $user->tokens()->delete(); // phones with the app log in again with the new password

        // After a staff reset the old recovery code is probably lost too, so give a new one.
        if ($forced) {
            return $this->showNewCode($user, 'Your new password is saved.');
        }

        return redirect()->route('home')->with('status', 'Your new password is saved.');
    }

    /** Make a new recovery code (the old one stops working). */
    public function newRecoveryCode(Request $request)
    {
        $request->validate(['current_password' => 'required|string']);
        if (! Hash::check($request->input('current_password'), $request->user()->password)) {
            return back()->withErrors(['recovery_password' => 'That is not your current password.']);
        }

        return $this->showNewCode($request->user(), 'Your old recovery code no longer works.');
    }

    public function showRecoveryCode(Request $request)
    {
        $code = $request->session()->get('recovery_code');
        if (! $code) {
            return redirect()->route('home');
        }

        return view('auth.recovery-code', ['code' => $code, 'next' => $request->session()->get('recovery_next', route('home'))]);
    }

    private function showNewCode($user, string $status)
    {
        $code = Passwords::makeRecoveryCode();
        $user->forceFill(['recovery_code' => Passwords::normalizeCode($code)])->save();

        return redirect()->route('recovery.show')->with('recovery_code', $code)->with('status', $status);
    }
}
