<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\Agreements;
use App\Services\Onboarding;
use App\Services\OtpService;
use App\Services\Passwords;
use App\Services\Phone;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * Sign-up: pick a side and a username, add a mobile number if you have one,
 * then a password and consent. A one-time recovery code is shown at the end.
 *
 * With a number and SMS_CODES=true, the number is confirmed with an SMS code.
 * Without SMS (or without a number), the account works but the number stays
 * "not confirmed" and staff check the person another way before verifying.
 * Progress is kept in the session under "signup".
 */
class SignupController extends Controller
{
    public function __construct(private OtpService $otp) {}

    public function create(Request $request)
    {
        return view('auth.signup', ['role' => $request->query('role')]);
    }

    public function start(Request $request)
    {
        $request->merge(['username' => Passwords::normalizeUsername($request->input('username'))]);
        $data = $request->validate([
            'role' => 'required|in:worker,employer',
            'username' => Passwords::usernameRules(),
            'phone' => 'nullable|string|max:20',
        ], Passwords::usernameMessages());

        $phone = null;
        if (filled($data['phone'] ?? null)) {
            $phone = Phone::normalize($data['phone']);
            if (! $phone) {
                return back()->withInput()->withErrors(['phone' => 'Type an 11-digit mobile number, like 0917 555 0142, or leave it empty.']);
            }
            if (User::where('phone', $phone)->exists()) {
                return back()->withInput()->withErrors(['phone' => 'This number already has an account. Log in instead, or leave the number empty.']);
            }
        }

        $sendCode = $phone && config('services.sms.codes');
        $request->session()->put('signup', [
            'role' => $data['role'], 'username' => $data['username'], 'phone' => $phone,
            'verified' => ! $sendCode, 'confirmed' => false,
        ]);

        if ($sendCode) {
            $this->otp->send($phone, 'signup');

            return redirect()->route('signup.code');
        }

        return redirect()->route('signup.password');
    }

    public function showCode(Request $request)
    {
        $signup = $request->session()->get('signup');

        return ($signup['phone'] ?? null) && ! $signup['verified']
            ? view('auth.code', ['phone' => $signup['phone'], 'action' => route('signup.verify'), 'resend' => route('signup.resend')])
            : redirect()->route('signup');
    }

    public function resend(Request $request)
    {
        $signup = $request->session()->get('signup');
        abort_unless(($signup['phone'] ?? null) && config('services.sms.codes'), 404);
        $this->otp->send($signup['phone'], 'signup');

        return back()->with('status', 'We sent a new code.');
    }

    public function verifyCode(Request $request)
    {
        $signup = $request->session()->get('signup');
        if (! ($signup['phone'] ?? null)) {
            return redirect()->route('signup');
        }

        $request->validate(['code' => 'required|digits:6']);

        if (! $this->otp->verify($signup['phone'], 'signup', $request->input('code'))) {
            return back()->withErrors(['code' => 'That code is wrong or has expired. Check the SMS or ask for a new one.']);
        }

        $request->session()->put('signup.verified', true);
        $request->session()->put('signup.confirmed', true);

        return redirect()->route('signup.password');
    }

    public function showPassword(Request $request)
    {
        $signup = $request->session()->get('signup');

        return ($signup['verified'] ?? false) ? view('auth.password', ['username' => $signup['username'], 'role' => $signup['role']]) : redirect()->route('signup');
    }

    public function store(Request $request)
    {
        $signup = $request->session()->get('signup');
        if (! ($signup['verified'] ?? false)) {
            return redirect()->route('signup');
        }

        $request->validate([
            'password' => Passwords::rules(),
            'adult' => 'accepted',
            'terms' => 'accepted',
            'consent' => 'accepted',
        ], Passwords::messages() + ['*.accepted' => 'Tick all three boxes to continue.']);

        if (Passwords::isWeak($request->input('password'), $signup['username'])) {
            return back()->withErrors(['password' => 'That password is too easy to guess. Try three words you will remember, like "mangga ulan bisikleta".']);
        }

        if (User::where('username', $signup['username'])->exists()
            || ($signup['phone'] && User::where('phone', $signup['phone'])->exists())) {
            $request->session()->forget('signup');

            return redirect()->route('signup')->with('error', 'Someone just took that username or number. Please start again.');
        }

        $code = Passwords::makeRecoveryCode();
        $user = User::create([
            'username' => $signup['username'],
            'phone' => $signup['phone'],
            'password' => $request->input('password'),
            'role' => $signup['role'],
            'last_login_at' => now(),
        ]);
        $user->forceFill([
            'recovery_code' => Passwords::normalizeCode($code),
            'phone_verified_at' => ($signup['confirmed'] ?? false) ? now() : null,
        ])->save();

        Agreements::record($user);

        $request->session()->forget('signup');
        Auth::login($user);
        $request->session()->regenerate();
        $request->session()->passwordConfirmed();
        $request->session()->put('face_next', Onboarding::next($user));

        return redirect()->route('recovery.show')
            ->with('recovery_code', $code)
            ->with('recovery_next', route('face.edit'));
    }
}
