<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\OtpService;
use App\Services\Phone;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * Sign-up: pick a side, mobile number, SMS code, then a 6-digit PIN and consent.
 * With SMS_CODES=false the code step is skipped and the number stays "not confirmed" for staff.
 * Progress is kept in the session under "signup".
 */
class SignupController extends Controller
{
    public function __construct(private OtpService $otp) {}

    public function create(Request $request)
    {
        return view('auth.signup', ['role' => $request->query('role')]);
    }

    public function sendCode(Request $request)
    {
        $data = $request->validate([
            'role' => 'required|in:worker,employer',
            'phone' => 'required|string',
        ]);

        $phone = Phone::normalize($data['phone']);
        if (! $phone) {
            return back()->withInput()->withErrors(['phone' => 'Type an 11-digit mobile number, like 0917 555 0142.']);
        }
        if (User::where('phone', $phone)->exists()) {
            return redirect()->route('login')->withInput(['phone' => $phone])
                ->with('status', 'This number already has an account. Log in with your PIN.');
        }

        // Without SMS codes, the number is saved as "not confirmed" and staff check it by phone.
        if (! config('services.sms.codes')) {
            $request->session()->put('signup', ['role' => $data['role'], 'phone' => $phone, 'verified' => true, 'confirmed' => false]);

            return redirect()->route('signup.pin');
        }

        $this->otp->send($phone, 'signup');
        $request->session()->put('signup', ['role' => $data['role'], 'phone' => $phone, 'verified' => false, 'confirmed' => false]);

        return redirect()->route('signup.code');
    }

    public function showCode(Request $request)
    {
        $signup = $request->session()->get('signup');

        return $signup ? view('auth.code', ['phone' => $signup['phone'], 'action' => route('signup.verify'), 'resend' => route('signup.resend')])
            : redirect()->route('signup');
    }

    public function resend(Request $request)
    {
        $signup = $request->session()->get('signup');
        abort_unless($signup && config('services.sms.codes'), 404);
        $this->otp->send($signup['phone'], 'signup');

        return back()->with('status', 'We sent a new code.');
    }

    public function verifyCode(Request $request)
    {
        $signup = $request->session()->get('signup');
        if (! $signup) {
            return redirect()->route('signup');
        }

        $request->validate(['code' => 'required|digits:6']);

        if (! $this->otp->verify($signup['phone'], 'signup', $request->input('code'))) {
            return back()->withErrors(['code' => 'That code is wrong or has expired. Check the SMS or ask for a new one.']);
        }

        $request->session()->put('signup.verified', true);
        $request->session()->put('signup.confirmed', true);

        return redirect()->route('signup.pin');
    }

    public function showPin(Request $request)
    {
        return $request->session()->get('signup.verified') ? view('auth.pin') : redirect()->route('signup');
    }

    public function store(Request $request)
    {
        $signup = $request->session()->get('signup');
        if (! ($signup['verified'] ?? false)) {
            return redirect()->route('signup');
        }

        $request->validate([
            'pin' => 'required|digits:6|confirmed',
            'adult' => 'accepted',
            'terms' => 'accepted',
            'consent' => 'accepted',
        ], [
            'pin.digits' => 'Your PIN must be exactly 6 numbers.',
            'pin.confirmed' => 'The two PINs are not the same.',
            '*.accepted' => 'Tick all three boxes to continue.',
        ]);

        if (in_array($request->input('pin'), User::WEAK_PINS, true)) {
            return back()->withErrors(['pin' => 'That PIN is too easy to guess. Pick another.']);
        }

        if (User::where('phone', $signup['phone'])->exists()) {
            $request->session()->forget('signup');

            return redirect()->route('login')->with('status', 'This number already has an account. Log in with your PIN.');
        }

        $user = User::create([
            'phone' => $signup['phone'],
            'pin' => $request->input('pin'),
            'role' => $signup['role'],
            'consented_at' => now(),
            'last_login_at' => now(),
        ]);
        $user->forceFill(['phone_verified_at' => ($signup['confirmed'] ?? false) ? now() : null])->save();

        $request->session()->forget('signup');
        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->route('profile.edit')->with('status', 'Your account is ready. Now tell us about yourself.');
    }
}
