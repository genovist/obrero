<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class JobPost extends Model
{
    protected $fillable = ['title', 'trade_id', 'workers_needed', 'daily_rate', 'barangay_id', 'details', 'status'];

    protected function casts(): array
    {
        return ['boosted_until' => 'datetime'];
    }

    public function employer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'employer_id');
    }

    public function trade(): BelongsTo
    {
        return $this->belongsTo(Trade::class);
    }

    public function barangay(): BelongsTo
    {
        return $this->belongsTo(Barangay::class);
    }

    public function applications(): HasMany
    {
        return $this->hasMany(Application::class);
    }

    public function isBoosted(): bool
    {
        return $this->boosted_until !== null && $this->boosted_until->isFuture();
    }

    /** Open posts, boosted first, then newest. Boosting only reorders; it hides nothing. */
    public function scopeBoard(Builder $q): Builder
    {
        return $q->where('status', 'open')
            ->orderByRaw('CASE WHEN boosted_until IS NOT NULL AND boosted_until > ? THEN 0 ELSE 1 END', [now()])
            ->latest();
    }

    /** A worker can open any open job, and a closed one only if they applied to it. Used by the website and the API. */
    public function isVisibleTo(User $worker): bool
    {
        return $this->status === 'open' || $this->applications()->where('worker_id', $worker->id)->exists();
    }

    public function agreedCount(): int
    {
        return $this->applications()->where('stage', 'agreed')->count();
    }
}
