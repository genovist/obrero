<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EmployerProfile extends Model
{
    protected $fillable = ['kind', 'first_name', 'last_name', 'business_name', 'barangay_id'];

    protected function casts(): array
    {
        return ['submitted_at' => 'datetime', 'verified_at' => 'datetime'];
    }

    public function requiredPapers(): array
    {
        return $this->kind === 'business'
            ? ['valid_id', 'clearance', 'business_permit']
            : ['valid_id', 'clearance'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** The staff member who approved this account. */
    public function verifier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by');
    }

    public function barangay(): BelongsTo
    {
        return $this->belongsTo(Barangay::class);
    }

    /** What workers see: business name, or first name + last initial. */
    public function displayName(): string
    {
        return $this->kind === 'business' && $this->business_name
            ? $this->business_name
            : $this->first_name.' '.mb_substr($this->last_name, 0, 1).'.';
    }

    public function fullName(): string
    {
        return $this->first_name.' '.$this->last_name;
    }
}
