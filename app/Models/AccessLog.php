<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use LogicException;

/** Append-only record of every view of an ID or paper. */
class AccessLog extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = ['viewer_id', 'document_id', 'subject_id', 'reason', 'unusual', 'ip_address'];

    protected function casts(): array
    {
        return ['unusual' => 'boolean'];
    }

    protected static function booted(): void
    {
        static::updating(fn () => throw new LogicException('The access log cannot be edited.'));
        static::deleting(fn () => throw new LogicException('The access log cannot be deleted.'));
    }

    public function viewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'viewer_id');
    }

    public function subject(): BelongsTo
    {
        return $this->belongsTo(User::class, 'subject_id');
    }

    public function document(): BelongsTo
    {
        return $this->belongsTo(Document::class);
    }
}
