<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class WorkerProfile extends Model
{
    /** Papers a worker must send before staff can verify them. */
    public const REQUIRED_PAPERS = ['bio_data', 'clearance', 'valid_id'];

    protected $fillable = [
        'first_name', 'last_name', 'birthday', 'barangay_id', 'years_experience',
        'daily_rate', 'about', 'available', 'hidden',
    ];

    protected function casts(): array
    {
        return [
            'birthday' => 'date',
            'available' => 'boolean',
            'hidden' => 'boolean',
            'submitted_at' => 'datetime',
            'verified_at' => 'datetime',
        ];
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

    public function trades(): BelongsToMany
    {
        return $this->belongsToMany(Trade::class);
    }

    /** Verified, not hidden, account active: what employers can find. */
    public function scopeSearchable(Builder $q): Builder
    {
        return $q->where('status', 'verified')->where('hidden', false)
            ->whereHas('user', fn ($u) => $u->where('status', 'active'));
    }

    /** The employers' worker search: searchable workers, filtered, available and experienced first. */
    public function scopeDirectory(Builder $query, array $filters): Builder
    {
        $q = trim((string) ($filters['q'] ?? ''));

        return $query->searchable()
            ->when($filters['trade'] ?? null, fn ($w, $t) => $w->whereHas('trades', fn ($x) => $x->matching($t)))
            ->when($filters['barangay'] ?? null, fn ($w, $b) => $w->where('barangay_id', $b))
            ->when($filters['max_rate'] ?? null, fn ($w, $r) => $w->where('daily_rate', '<=', (int) $r))
            ->when($filters['available'] ?? false, fn ($w) => $w->where('available', true))
            ->when($q !== '', fn ($w) => $w->where(fn ($x) => $x
                ->whereHas('trades', fn ($t) => $t->where('name', 'like', "%{$q}%")->orWhere('name_hil', 'like', "%{$q}%"))
                ->orWhereHas('barangay', fn ($b) => $b->where('name', 'like', "%{$q}%")->orWhere('alias', 'like', "%{$q}%"))
                ->orWhere('about', 'like', "%{$q}%")))
            ->orderByDesc('available')->orderByDesc('years_experience');
    }

    public function fullName(): string
    {
        return $this->first_name.' '.$this->last_name;
    }

    public function initials(): string
    {
        return mb_strtoupper(mb_substr($this->first_name, 0, 1).mb_substr($this->last_name, 0, 1));
    }
}
