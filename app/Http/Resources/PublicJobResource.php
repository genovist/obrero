<?php

namespace App\Http\Resources;

use App\Models\JobPost;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * A job as anyone on any website may see it. Leaves out the employer, and also the title and details:
 * employers type those freely, so they can hold names, numbers and addresses.
 *
 * @mixin JobPost
 */
class PublicJobResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'work' => $this->trade->only(['id', 'name', 'name_hil', 'category']),
            'daily_rate' => $this->daily_rate, // pesos
            'workers_needed' => $this->workers_needed,
            'barangay' => $this->barangay->only(['id', 'name', 'alias', 'municipality']),
            'posted_at' => $this->created_at,
            'url' => route('jobs.show', $this->id),
        ];
    }
}
