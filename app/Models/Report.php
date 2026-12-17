<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Report extends Model
{
    public const TYPES = [
        'unpaid' => ['Not paid, or paid less than agreed', 'Wala ginbayaran ukon kulang ang bayad'],
        'fee' => ['Asked me to pay a fee', 'Ginpabayad ako sang fee'],
        'harassment' => ['Harassment or abuse', 'Ginpang-harass ukon gin-abuso'],
        'unsafe' => ['Unsafe worksite', 'Delikado nga lugar sang obra'],
        'fake' => ['Fake profile or papers', 'Peke nga profile ukon papeles'],
        'other' => ['Something else', 'Iban pa'],
    ];

    protected $fillable = ['reporter_id', 'subject_id', 'job_post_id', 'type', 'details', 'status', 'staff_note'];

    public function reporter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reporter_id');
    }

    public function subject(): BelongsTo
    {
        return $this->belongsTo(User::class, 'subject_id');
    }
}
