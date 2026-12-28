<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\Phone;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/** Staff: find an account by mobile number and give a temporary PIN after checking the person's ID. */
class AccountController extends Controller
{
    public function index(Request $request)
    {
        $phone = Phone::normalize((string) $request->query('phone'));

        return view('admin.accounts', [
            'searched' => $request->filled('phone'),
            'account' => $phone ? User::with(['workerProfile', 'employerProfile'])->where('phone', $phone)->first() : null,
            'canReset' => $this->canReset($request->user()),
        ]);
    }

    public function resetPin(Request $request, User $user)
    {
        abort_unless($this->canReset($request->user()), 403);
        // Staff PINs are only set on the server: php artisan obrero:staff
        abort_if($user->isStaff(), 403);

        $request->validate(['checked' => 'accepted'], ['checked.accepted' => 'Tick the box once you have checked their ID.']);

        do {
            $temporary = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
        } while (in_array($temporary, User::WEAK_PINS, true));

        $user->forceFill(['pin' => $temporary, 'pin_must_change' => true, 'remember_token' => null])->save();
        // Log out every device that was signed in with the old PIN.
        if (config('session.driver') === 'database') {
            DB::table(config('session.table', 'sessions'))->where('user_id', $user->id)->delete();
        }
        Log::info('PIN reset by staff', ['account' => $user->id, 'staff' => $request->user()->id]);

        return redirect()->route('admin.accounts', ['phone' => $user->phone])
            ->with('temporary_pin', $temporary);
    }

    private function canReset(User $staff): bool
    {
        return in_array($staff->staff_role, ['super_admin', 'safety'], true);
    }
}
