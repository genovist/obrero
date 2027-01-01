<?php

namespace App\Http\Resources;

use App\Models\WorkerProfile;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * A worker as an employer sees them: first name and last initial, never a phone number, birthday or paper.
 *
 * @mixin WorkerProfile
 */
class WorkerResource extends JsonResource
{
    private bool $detailed = false;

    /** Also say who approved the worker, as on their page of the website. */
    public function detailed(): static
    {
        $this->detailed = true;

        return $this;
    }

    public function toArray(Request $request): array
    {
        return [
            'id' => $this->user_id,
            'name' => $this->first_name.' '.mb_substr($this->last_name, 0, 1).'.',
            'verified' => $this->status === 'verified',
            'available' => $this->available,
            'years_experience' => $this->years_experience,
            'daily_rate' => $this->daily_rate, // pesos
            'about' => $this->about,
            'trades' => $this->trades->map->only(['id', 'name', 'name_hil', 'category'])->values(),
            'barangay' => $this->barangay?->only(['id', 'name', 'alias', 'municipality']),
        ] + ($this->detailed ? [
            'verified_by' => $this->verifier?->approverName() ?? 'Obreros staff',
            'verified_at' => $this->verified_at,
            'clearance' => $this->cleared('clearance')->with('reviewer.barangay', 'reviewer.city')->latest('id')->first()?->approvedBy(),
            'licensed' => $this->cleared('license')->exists(),
        ] : []);
    }

    private function cleared(string $type)
    {
        return $this->user->documents()->where('type', $type)->where('status', 'cleared');
    }
}
