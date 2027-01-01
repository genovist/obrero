<?php

namespace App\Http\Resources;

use App\Models\JobPost;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * A job as a worker sees it. Fields are listed one by one so a new database column never leaks out.
 * Load `applications` for the current worker only.
 *
 * @mixin JobPost
 */
class JobPostResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'title' => $this->title,
            'details' => $this->details,
            'status' => $this->status,
            'daily_rate' => $this->daily_rate, // pesos
            'workers_needed' => $this->workers_needed,
            'priority' => $this->isBoosted(),
            'trade' => $this->trade->only(['id', 'name', 'name_hil', 'category', 'license_rule']),
            'barangay' => $this->barangay->only(['id', 'name', 'alias', 'municipality']),
            'employer' => ['name' => $this->employer->employerProfile?->displayName()],
            'my_application' => $this->applications->first()?->only(['stage', 'created_at']),
            'posted_at' => $this->created_at,
        ];
    }
}
