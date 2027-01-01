<?php

namespace App\Http\Resources;

use App\Models\Application;
use App\Models\JobPost;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * A job as the employer who posted it sees it. Never send it to anyone else.
 *
 * @mixin JobPost
 */
class HireJobResource extends JsonResource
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
            'trade' => $this->trade->only(['id', 'name', 'name_hil', 'category', 'license_rule']),
            'barangay' => $this->barangay->only(['id', 'name', 'alias', 'municipality']),
            'posted_at' => $this->created_at,
            'applications_count' => $this->applications_count,
            'applications' => $this->whenLoaded('applications', fn () => $this->applications->sortByDesc('id')->values()->map(fn (Application $a) => [
                'id' => $a->id,
                'stage' => $a->stage,
                'applied_at' => $a->created_at,
                'worker' => $a->worker->workerProfile ? new WorkerResource($a->worker->workerProfile) : null,
            ])),
        ];
    }
}
