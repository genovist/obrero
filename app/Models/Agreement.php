<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use LogicException;

/** Append-only proof of consent: one row each time someone accepts the terms or the privacy notice. */
class Agreement extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = ['user_id', 'document', 'version'];

    protected static function booted(): void
    {
        static::updating(fn () => throw new LogicException('Agreements cannot be edited.'));
        static::deleting(fn () => throw new LogicException('Agreements cannot be deleted.'));
    }
}
