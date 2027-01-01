<?php

namespace App\Services;

use App\Models\Agreement;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/** Which version of the terms and privacy notice is live, and who accepted it. */
class Agreements
{
    /** Changing config('legal.version') asks everyone to accept again at their next page. */
    public static function version(): string
    {
        return (string) config('legal.version', '2027-01-01');
    }

    public static function record(User $user): void
    {
        DB::transaction(function () use ($user) {
            foreach (['terms', 'privacy'] as $document) {
                Agreement::create(['user_id' => $user->id, 'document' => $document, 'version' => self::version()]);
            }
            $user->forceFill(['agreed_version' => self::version(), 'consented_at' => now()])->save();
        });
    }

    /** Obreros' own staff work under their contract with Obreros, so only members and LGU staff are asked. */
    public static function needed(User $user): bool
    {
        return (! $user->isStaff() || $user->isLguStaff()) && $user->agreed_version !== self::version();
    }
}
