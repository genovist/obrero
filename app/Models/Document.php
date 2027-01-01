<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Document extends Model
{
    public const LABELS = [
        'bio_data' => ['Bio data', 'Bio data'],
        'clearance' => ['Barangay clearance', 'Barangay clearance'],
        'valid_id' => ['Valid ID', 'Valid nga ID'],
        'business_permit' => ['Business permit or DTI/SEC', 'Business permit ukon DTI/SEC'],
        'license' => ['License or certificate', 'Lisensya ukon sertipiko'],
        'work_photo' => ['Photo of your work', 'Litrato sang imo obra'],
    ];

    protected $fillable = ['type', 'path', 'mime', 'size', 'license_number', 'valid_until'];

    protected function casts(): array
    {
        return ['valid_until' => 'date', 'reviewed_at' => 'datetime'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** The staff member who cleared or returned this paper. */
    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    /** "Approved by Maria Santos, Barangay Secretary, Barangay XI (Gawahon) on 3 Jan 2027", or null while not cleared. */
    public function approvedBy(): ?string
    {
        return $this->status === 'cleared'
            ? 'Approved by '.($this->reviewer?->approverName() ?? 'Obreros staff').($this->reviewed_at ? ' on '.$this->reviewed_at->timezone('Asia/Manila')->format('j M Y') : '')
            : null;
    }

    public function label(): string
    {
        return self::LABELS[$this->type][0] ?? $this->type;
    }
}
