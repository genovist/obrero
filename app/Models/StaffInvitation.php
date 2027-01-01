<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** An emailed link that activates an LGU staff account, or sets a new password for one. Only a hash of the link is kept. */
class StaffInvitation extends Model
{
    public const DAYS = 7;

    protected $guarded = [];

    protected $hidden = ['token_hash'];

    protected function casts(): array
    {
        return ['expires_at' => 'datetime', 'accepted_at' => 'datetime', 'revoked_at' => 'datetime'];
    }

    public static function hash(string $token): string
    {
        return hash('sha256', $token);
    }

    public static function findOpen(string $token): ?self
    {
        return static::open()->where('token_hash', self::hash($token))->first();
    }

    /** Not used, not cancelled, not expired. */
    public function scopeOpen(Builder $q): Builder
    {
        return $q->whereNull('accepted_at')->whereNull('revoked_at')->where('expires_at', '>', now());
    }

    public function city(): BelongsTo
    {
        return $this->belongsTo(City::class);
    }

    public function barangay(): BelongsTo
    {
        return $this->belongsTo(Barangay::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function inviter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'invited_by');
    }

    public function isPasswordReset(): bool
    {
        return $this->user_id !== null;
    }

    /** Where this person works: "Barangay XI (Gawahon)" or "Victorias City". */
    public function office(): string
    {
        return $this->barangay?->label() ?? $this->city->name;
    }
}
