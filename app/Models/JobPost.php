<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Validation\Rule;

class JobPost extends Model
{
    protected $fillable = ['title', 'trade_id', 'workers_needed', 'daily_rate', 'barangay_id', 'details', 'status'];

    protected function casts(): array
    {
        return ['boosted_until' => 'datetime'];
    }

    /** What a new job needs. Used by the website and the API. */
    public static function rules(): array
    {
        return [
            'title' => 'required|string|max:100',
            'trade_id' => ['required', Rule::in(Trade::open()->pluck('id'))],
            'workers_needed' => 'required|integer|min:1|max:200',
            'daily_rate' => 'required|integer|min:100|max:10000',
            'barangay_id' => 'required|exists:barangays,id',
            'details' => 'required|string|max:2000',
        ];
    }

    public static function ruleMessages(): array
    {
        return ['trade_id.in' => 'That kind of work is coming soon. Please choose one that is open now.'];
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

    /** What other websites may list: open jobs whose employer is still approved and active. */
    public function scopePublicFeed(Builder $q): Builder
    {
        return $q->board()->whereHas('employer', fn ($u) => $u->where('status', 'active')
            ->whereHas('employerProfile', fn ($p) => $p->where('status', 'verified')));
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
