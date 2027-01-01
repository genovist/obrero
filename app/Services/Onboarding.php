<?php

namespace App\Services;

use App\Models\User;

/** The page to open right after an account is made, for website sign-ups and for LGU staff activated by email. */
class Onboarding
{
    /** The face step plugs in here: return its page until the person has set it up or skipped it. */
    public static function next(User $user): string
    {
        return $user->isStaff() ? route('admin.queue') : route('profile.edit');
    }
}
