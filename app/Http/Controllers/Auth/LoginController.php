<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\Login;
use App\Services\OtpService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * Log in with a username (or mobile number) and password.
 * Staff with a number also need an SMS code every time, when SMS codes are on.
 */
class LoginController extends Controller
{
    public function __construct(private OtpService $otp, private Login $login) {}

    public function show()
    {
        return view('auth.login');
    }

    public function login(Request $request)
    {
        $request->validate(['login' => 'required|string|max:120', 'password' => 'required|string|max:72']);

        $user = $this->login->check($request->input('login'), $request->input('password'));

        if (! $user) {
            return back()->withInput($request->only('login'))->withErrors(['password' => 'The username or password is wrong.']);
        }
        if ($why = $this->login->refusal($user)) {
            return back()->withErrors(['login' => $why]);
        }

        if ($this->login->needsStaffCode($user)) {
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
        $this->login->finish($request, $user);

        return redirect()->to($this->login->destination($user));
    }
}
