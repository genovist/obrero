<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** A city or municipality on Obreros. Its city admin invites the LGU and barangay staff who check papers there. */
class City extends Model
{
    protected $fillable = ['name', 'province'];

    public function barangays(): HasMany
    {
        return $this->hasMany(Barangay::class)->orderBy('sort');
    }

    public function staff(): HasMany
    {
        return $this->hasMany(User::class)->where('role', User::STAFF);
    }

    public function invitations(): HasMany
    {
        return $this->hasMany(StaffInvitation::class);
    }
}
