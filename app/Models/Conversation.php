<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Conversation extends Model
{
    protected $fillable = ['employer_id', 'worker_id', 'job_post_id', 'number_shared', 'last_message_at'];

    protected function casts(): array
    {
        return ['number_shared' => 'boolean', 'last_message_at' => 'datetime'];
    }

    public function employer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'employer_id');
    }

    public function worker(): BelongsTo
    {
        return $this->belongsTo(User::class, 'worker_id');
    }

    public function jobPost(): BelongsTo
    {
        return $this->belongsTo(JobPost::class);
    }

    public function messages(): HasMany
    {
        return $this->hasMany(Message::class)->oldest();
    }

    public function includes(User $user): bool
    {
        return in_array($user->id, [$this->employer_id, $this->worker_id], true);
    }

    public function otherParty(User $user): User
    {
        return $user->id === $this->employer_id ? $this->worker : $this->employer;
    }
}
