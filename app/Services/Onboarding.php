<?php

namespace App\Services;

use App\Models\User;

/** The page to open right after an account is made, for website sign-ups and for LGU staff activated by email. */
class Onboarding
{
    /** Offers face login first. Setting it up or pressing "Not now" goes on to the page in face_next. */
    public static function next(User $user): string
    {
        session()->put('face_next', $user->isStaff() ? route('admin.queue') : route('profile.edit'));

        return route('face.edit');
    }
}
