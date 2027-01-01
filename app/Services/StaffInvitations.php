<?php

namespace App\Services;

use App\Mail\StaffInvitationMail;
use App\Models\StaffInvitation;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Throwable;

/** Makes the activation links for LGU staff and emails them. */
class StaffInvitations
{
    /** False on a live site that has no email account set up: links would only reach the log file. */
    public static function canSend(): bool
    {
        return ! (app()->isProduction() && in_array(config('mail.default'), ['log', 'array'], true));
    }

    /** Only government addresses, like name@victoriascity.gov.ph. */
    public static function isGovernmentEmail(string $email): bool
    {
        $host = mb_strtolower(Str::afterLast($email, '@'));

        foreach (config('services.staff_email_domains') as $domain) {
            if ($host === $domain || str_ends_with($host, '.'.$domain)) {
                return true;
            }
        }

        return false;
    }

    /** Emails a new link; older open links for the same address stop working. Returns false when the email could not be sent. */
    public function send(User $by, array $details): bool
    {
        $token = Str::random(64);

        try {
            DB::transaction(function () use ($by, $details, $token) {
                StaffInvitation::open()->where('email', $details['email'])->update(['revoked_at' => now()]);
                $invitation = StaffInvitation::create($details + [
                    'invited_by' => $by->id,
                    'token_hash' => StaffInvitation::hash($token),
                    'expires_at' => now()->addDays(StaffInvitation::DAYS),
                ]);
                Mail::to($invitation->email)->send(new StaffInvitationMail($invitation, route('invitation.show', $token)));
            });
        } catch (Throwable $e) {
            report($e);

            return false;
        }

        return true;
    }
}
