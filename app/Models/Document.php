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

    public function label(): string
    {
        return self::LABELS[$this->type][0] ?? $this->type;
    }
}
