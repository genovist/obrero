<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\City;
use App\Models\StaffInvitation;
use App\Models\User;
use App\Services\StaffInvitations;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\Rule;

/** A city's own staff. Super admins invite the city admin; the city admin invites LGU and barangay staff. */
class TeamController extends Controller
{
    public function mine(Request $request)
    {
        abort_unless($request->user()->staff_role === User::CITY_ADMIN, 404);

        return redirect()->route('admin.team', $request->user()->city_id);
    }

    public function index(Request $request, City $city)
    {
        $roles = $this->roles($request, $city);

        return view('admin.team', [
            'city' => $city->load('barangays'),
            'roles' => $roles,
            'staff' => $city->staff()->with('barangay')->orderBy('name')->get(),
            'invitations' => $city->invitations()->whereNull('user_id')->whereNull('revoked_at')->with('barangay')->latest()->get(),
            'canSend' => StaffInvitations::canSend(),
        ]);
    }

    public function invite(Request $request, City $city, StaffInvitations $invitations)
    {
        $roles = $this->roles($request, $city);
        $request->merge(['email' => mb_strtolower(trim((string) $request->input('email')))]);

        $data = $request->validate([
            'name' => 'required|string|max:100',
            'position' => 'required|string|max:80',
            'email' => ['required', 'email', 'max:120', 'unique:users,email', function ($attribute, $value, $fail) {
                if (! StaffInvitations::isGovernmentEmail((string) $value)) {
                    $fail('Use their government email, one that ends in '.implode(' or ', config('services.staff_email_domains')).'.');
                }
            }],
            'staff_role' => ['required', Rule::in($roles)],
            'barangay_id' => ['required_if:staff_role,barangay', 'nullable', Rule::exists('barangays', 'id')->where('city_id', $city->id)],
        ], [
            'email.unique' => 'Someone already has an account with that email.',
            'barangay_id.required_if' => 'Choose the barangay this person works for.',
        ]);
        if ($data['staff_role'] !== User::BARANGAY) {
            $data['barangay_id'] = null;
        }

        return $this->send($request, $invitations, $data + ['city_id' => $city->id]);
    }

    /** Send a waiting invitation again, with a fresh link. */
    public function resend(Request $request, StaffInvitation $invitation, StaffInvitations $invitations)
    {
        $this->authorizeInvitation($request, $invitation);

        return $this->send($request, $invitations, $invitation->only(['name', 'position', 'email', 'staff_role', 'city_id', 'barangay_id']), $invitation);
    }

    public function cancel(Request $request, StaffInvitation $invitation)
    {
        $this->authorizeInvitation($request, $invitation);
        $invitation->update(['revoked_at' => now()]);

        return back()->with('status', 'Invitation cancelled. The link no longer works.');
    }

    /** Email a link to set a new password. Staff can't use recovery codes. */
    public function password(Request $request, User $user, StaffInvitations $invitations)
    {
        abort_unless($request->user()->manages($user) && $user->status === 'active', 403);

        return $this->send($request, $invitations, $user->only(['name', 'position', 'email', 'staff_role', 'city_id', 'barangay_id']) + ['user_id' => $user->id]);
    }

    public function status(Request $request, User $user)
    {
        abort_unless($request->user()->manages($user), 403);
        $data = $request->validate(['status' => 'required|in:active,suspended']);

        $user->forceFill($data + ['remember_token' => null])->save();
        if ($data['status'] !== 'active') {
            $user->endSessions();
            StaffInvitation::open()->where('user_id', $user->id)->update(['revoked_at' => now()]);
        }
        Log::info('LGU staff status changed', ['account' => $user->id, 'status' => $data['status'], 'by' => $request->user()->id]);

        return back()->with('status', $user->name.($data['status'] === 'active' ? ' can log in again.' : ' can no longer log in.'));
    }

    private function send(Request $request, StaffInvitations $invitations, array $details, ?StaffInvitation $replaces = null)
    {
        if (! StaffInvitations::canSend()) {
            return back()->withInput()->with('error', 'Email is not set up on this site yet, so the invitation was not sent.');
        }
        if (! $invitations->send($request->user(), $details)) {
            return back()->withInput()->with('error', 'The email could not be sent. Check the address and try again.');
        }
        $replaces?->update(['revoked_at' => now()]);

        return back()->with('status', "Email sent to {$details['email']}. The link works for ".StaffInvitation::DAYS.' days.');
    }

    /** The roles this person may give out in this city; 403 when none. */
    private function roles(Request $request, City $city): array
    {
        $roles = $request->user()->invitableRoles($city->id);
        abort_if($roles === [], 403);

        return $roles;
    }

    private function authorizeInvitation(Request $request, StaffInvitation $invitation): void
    {
        abort_unless(in_array($invitation->staff_role, $request->user()->invitableRoles($invitation->city_id), true), 403);
        abort_if($invitation->accepted_at || $invitation->revoked_at || $invitation->user_id, 404);
    }
}
