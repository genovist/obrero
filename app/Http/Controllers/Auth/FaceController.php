<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Services\Login;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Laravel\Passkeys\Actions\GenerateRegistrationOptions;
use Laravel\Passkeys\Actions\GenerateVerificationOptions;
use Laravel\Passkeys\Actions\StorePasskey;
use Laravel\Passkeys\Actions\VerifyPasskey;
use Laravel\Passkeys\Exceptions\InvalidPasskeyException;
use Laravel\Passkeys\Http\Requests\PasskeyRegistrationRequest;
use Laravel\Passkeys\Http\Requests\PasskeyVerificationRequest;
use Laravel\Passkeys\Support\WebAuthn;

/**
 * Face login with passkeys: the phone checks the face (or fingerprint, or PIN)
 * and signs a one-time challenge. Obreros only ever holds a public key.
 */
class FaceController extends Controller
{
    private const MAX_DEVICES = 10;

    public function __construct(private Login $login) {}

    /**
     * Set up this phone, and see or remove the ones already set up.
     * During sign-up, session('face_next') holds the next step: it adds "Not now" and is where setting up leads.
     */
    public function edit(Request $request)
    {
        return view('auth.face', [
            'devices' => $request->user()->passkeys()->latest()->get(),
            'offerSkip' => $request->session()->has('face_next'),
            'askPassword' => ! $this->login->justProved($request),
        ]);
    }

    /** Step 1 of setting up: a challenge for the phone. Asks for the password again if the login is not fresh. */
    public function setupOptions(Request $request, GenerateRegistrationOptions $generate)
    {
        $user = $request->user();

        if (! $this->login->justProved($request)) {
            $key = 'face-password:'.$user->id;
            if (RateLimiter::tooManyAttempts($key, 5)) {
                return response()->json(['message' => 'Too many tries. Wait 15 minutes, then try again.'], 422);
            }
            if (! Hash::check((string) $request->input('current_password'), $user->password)) {
                RateLimiter::hit($key, 900);

                return response()->json(['message' => 'That is not your current password.'], 422);
            }
            $request->session()->passwordConfirmed();
        }
        if ($user->passkeys()->count() >= self::MAX_DEVICES) {
            return response()->json(['message' => 'You already have '.self::MAX_DEVICES.' devices. Remove one first.'], 422);
        }

        $options = $generate($user);
        $request->session()->put('passkey.registration_options', WebAuthn::toJson($options));

        return response()->json(['options' => WebAuthn::toBrowserArray($options)]);
    }

    /** Step 2: save the public key the phone made. */
    public function store(PasskeyRegistrationRequest $request, StorePasskey $store)
    {
        $store($request->user(), $request->string('name')->limit(60, '')->toString(), $request->credential(), $request->registrationOptions());
        $request->session()->flash('status', 'Done. Next time, you can log in with your face, fingerprint or screen lock on this device.');

        return response()->json(['redirect' => $request->session()->pull('face_next', route('face.edit'))]);
    }

    /** "Not now" during sign-up. */
    public function skip(Request $request)
    {
        return redirect()->to($request->session()->pull('face_next', route('home')));
    }

    public function destroy(Request $request, int $device)
    {
        $request->user()->passkeys()->findOrFail($device)->delete();

        return redirect()->route('face.edit')->with('status', 'Removed. That device can no longer log in with a face.');
    }

    /** Step 1 of logging in. No username is asked, so nothing here reveals who has an account. */
    public function loginOptions(Request $request, GenerateVerificationOptions $generate)
    {
        $options = $generate();
        $request->session()->put('passkey.verification_options', WebAuthn::toJson($options));

        return response()->json(['options' => WebAuthn::toBrowserArray($options)]);
    }

    /** Step 2: check the phone's signature, then the same account rules as a password login. */
    public function login(PasskeyVerificationRequest $request, VerifyPasskey $verify)
    {
        $user = $verify($request->credential(), $request->verificationOptions())->user;

        if ($why = $this->login->refusal($user)) {
            throw InvalidPasskeyException::make($why);
        }
        $this->login->finish($request, $user);

        return response()->json(['redirect' => $this->login->destination($user)]);
    }
}
