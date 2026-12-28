<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

/** Change your PIN. Required after staff gave a temporary one. */
class PinController extends Controller
{
    public function edit(Request $request)
    {
        return view('auth.pin-change', ['forced' => $request->user()->pin_must_change]);
    }

    public function update(Request $request)
    {
        $user = $request->user();

        $request->validate([
            'current_pin' => 'required|digits:6',
            'pin' => 'required|digits:6|confirmed',
        ], [
            'pin.digits' => 'Your PIN must be exactly 6 numbers.',
            'pin.confirmed' => 'The two PINs are not the same.',
        ]);

        if (! Hash::check($request->input('current_pin'), $user->pin)) {
            return back()->withErrors(['current_pin' => 'That is not your current PIN.']);
        }
        if (in_array($request->input('pin'), User::WEAK_PINS, true) || $request->input('pin') === $request->input('current_pin')) {
            return back()->withErrors(['pin' => 'Pick a new PIN that is hard to guess.']);
        }

        $user->forceFill(['pin' => $request->input('pin'), 'pin_must_change' => false])->save();

        return redirect()->route('home')->with('status', 'Your new PIN is saved.');
    }
}
