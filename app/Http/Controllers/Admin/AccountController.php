<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\Passwords;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/** Staff: find an account by username or mobile number, and give a temporary password after checking the person's ID. */
class AccountController extends Controller
{
    public function index(Request $request)
    {
        $q = (string) $request->query('q');

        return view('admin.accounts', [
            'searched' => $q !== '',
            'account' => $q !== '' ? User::findByLogin($q)?->load(['workerProfile', 'employerProfile']) : null,
            'canReset' => $this->canReset($request->user()),
        ]);
    }

    public function resetPassword(Request $request, User $user)
    {
        abort_unless($this->canReset($request->user()), 403);
        // Staff passwords are only set on the server: php artisan obrero:staff
        abort_if($user->isStaff(), 403);

        $request->validate(['checked' => 'accepted'], ['checked.accepted' => 'Tick the box once you have checked their ID.']);

        $temporary = Passwords::makeTemporary();
        $user->forceFill(['password' => $temporary, 'password_must_change' => true, 'remember_token' => null])->save();
        $user->passkeys()->delete(); // every phone must be set up for face login again
        $user->tokens()->delete(); // and log in to the app again

        // Log out every device that was signed in with the old password.
        if (config('session.driver') === 'database') {
            DB::table(config('session.table', 'sessions'))->where('user_id', $user->id)->delete();
        }
        Log::info('Password reset by staff', ['account' => $user->id, 'staff' => $request->user()->id]);

        return redirect()->route('admin.accounts', ['q' => $user->username ?? $user->phone])
            ->with('temporary_password', $temporary);
    }

    private function canReset(User $staff): bool
    {
        return in_array($staff->staff_role, ['super_admin', 'safety'], true);
    }
}
