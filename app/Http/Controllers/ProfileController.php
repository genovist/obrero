<?php

namespace App\Http\Controllers;

use App\Models\Barangay;
use App\Models\Trade;
use App\Models\User;
use App\Services\Phone;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/** The "Me" page: a worker's or employer's own profile. */
class ProfileController extends Controller
{
    public function edit(Request $request)
    {
        $user = $request->user();
        abort_if($user->isStaff(), 404);

        return view($user->isWorker() ? 'worker.profile' : 'employer.profile', [
            'user' => $user,
            'profile' => $user->profile(),
            'barangays' => Barangay::options(),
            'trades' => Trade::grouped(),
        ]);
    }

    public function update(Request $request)
    {
        $user = $request->user();
        abort_if($user->isStaff(), 404);

        $common = [
            'first_name' => 'required|string|max:60',
            'last_name' => 'required|string|max:60',
            'barangay_id' => 'required|exists:barangays,id',
        ];

        $contact = $this->validateContact($request);

        if ($user->isWorker()) {
            // Coming-soon work can't be added, but a worker who already has it may keep it.
            $allowedTrades = Trade::open()->pluck('id')->merge($user->workerProfile?->trades()->pluck('trades.id') ?? []);

            $data = $request->validate($common + [
                'birthday' => 'required|date|before:-18 years',
                'trades' => 'required|array|min:1|max:4',
                'trades.*' => Rule::in($allowedTrades),
                'years_experience' => 'required|integer|min:0|max:60',
                'daily_rate' => 'required|integer|min:100|max:10000',
                'about' => 'nullable|string|max:600',
            ], [
                'birthday.before' => 'You must be 18 or older to work through Obreros.',
                'trades.*.in' => 'That kind of work is coming soon. Please choose one that is open now.',
            ]);

            $profile = $user->workerProfile ?? $user->workerProfile()->make();
            $profile->fill(collect($data)->except('trades')->all());
            $nameChanged = $profile->isDirty(['first_name', 'last_name', 'birthday']);
            $profile->save();
            $profile->trades()->sync($data['trades']);
            $user->setRelation('workerProfile', $profile);
        } else {
            $data = $request->validate($common + [
                'kind' => ['required', Rule::in(['household', 'business'])],
                'business_name' => 'required_if:kind,business|nullable|string|max:120',
            ]);

            $profile = $user->employerProfile ?? $user->employerProfile()->make();
            $profile->fill($data);
            $nameChanged = $profile->isDirty(['first_name', 'last_name', 'kind', 'business_name']);
            $profile->save();
            $user->setRelation('employerProfile', $profile);
        }

        $user->fill($contact);
        if ($user->isDirty('phone')) {
            $user->phone_verified_at = null; // a new number has not been confirmed by SMS
        }
        $user->save();

        // Changing the name or birthday on a verified profile means the papers must be checked again.
        if ($nameChanged && $profile->status === 'verified') {
            $profile->forceFill(['status' => 'pending', 'verified_at' => null, 'submitted_at' => now()])->save();
        }

        $profile->refresh();

        return redirect()->route($profile->status === 'draft' ? 'papers.index' : 'home')->with('status', 'Saved.');
    }

    /** Workers: "Available for work" and "Hide my profile". */
    public function visibility(Request $request)
    {
        $profile = $request->user()->workerProfile;
        abort_unless($profile, 404);

        $profile->update([
            'available' => $request->boolean('available'),
            'hidden' => $request->boolean('hidden'),
        ]);

        return back()->with('status', 'Saved.');
    }

    /** Own mobile number and a relative's number: both optional, both normalized to 09XXXXXXXXX. */
    private function validateContact(Request $request): array
    {
        $user = $request->user();
        $request->validate([
            'phone' => 'nullable|string|max:20',
            'contact_name' => 'nullable|string|max:60',
            'contact_phone' => 'nullable|string|max:20',
        ]);

        $errors = [];
        $out = ['contact_name' => $request->input('contact_name') ?: null];
        foreach (['phone', 'contact_phone'] as $field) {
            $raw = $request->input($field);
            $out[$field] = filled($raw) ? Phone::normalize($raw) : null;
            if (filled($raw) && ! $out[$field]) {
                $errors[$field] = 'Type an 11-digit mobile number, like 0917 555 0142, or leave it empty.';
            }
        }
        if ($out['phone'] && User::where('phone', $out['phone'])->whereKeyNot($user->id)->exists()) {
            $errors['phone'] = 'Another account already uses this number.';
        }
        if ($out['contact_phone'] && $out['contact_phone'] === $out['phone']) {
            $out['contact_phone'] = null;
        }
        if ($errors) {
            throw ValidationException::withMessages($errors);
        }

        return $out;
    }
}
