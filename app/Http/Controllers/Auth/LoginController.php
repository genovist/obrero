<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\OtpService;
use App\Services\Phone;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;

/** Log in with mobile number + PIN. Staff also need an SMS code every time, when SMS codes are on. */
class LoginController extends Controller
{
    public function __construct(private OtpService $otp) {}

    public function show()
    {
        return view('auth.login');
    }

    public function login(Request $request)
    {
        $request->validate(['phone' => 'required|string', 'pin' => 'required|digits:6']);

        $phone = Phone::normalize($request->input('phone'));
        $user = $phone ? User::where('phone', $phone)->first() : null;

        if (! $user || ! Hash::check($request->input('pin'), $user->pin)) {
            return back()->withInput($request->only('phone'))->withErrors(['pin' => 'The number or PIN is wrong.']);
        }
        if ($user->status !== 'active') {
            return back()->withErrors(['phone' => 'This account is suspended. Call the Obrero safety team for help.']);
        }

        if ($user->isStaff() && config('services.sms.codes')) {
            $this->otp->send($user->phone, 'staff_login');
            $request->session()->put('staff_login', $user->id);

            return redirect()->route('login.code');
        }

        return $this->finish($request, $user);
    }

    public function showCode(Request $request)
    {
        $id = $request->session()->get('staff_login');
        if (! $id) {
            return redirect()->route('login');
        }

        return view('auth.code', ['phone' => User::findOrFail($id)->phone, 'action' => route('login.verify'), 'resend' => null]);
    }

    public function verifyCode(Request $request)
    {
        $user = User::find($request->session()->get('staff_login'));
        if (! $user) {
            return redirect()->route('login');
        }

        $request->validate(['code' => 'required|digits:6']);
        if (! $this->otp->verify($user->phone, 'staff_login', $request->input('code'))) {
            return back()->withErrors(['code' => 'That code is wrong or has expired.']);
        }

        $request->session()->forget('staff_login');

        return $this->finish($request, $user);
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('landing');
    }

    private function finish(Request $request, User $user)
    {
        Auth::login($user, true);
        $request->session()->regenerate();
        $user->forceFill(['last_login_at' => now()])->save();

        if ($user->pin_must_change) {
            return redirect()->route('pin.edit');
        }

        return redirect()->intended(route('home'));
    }
}
