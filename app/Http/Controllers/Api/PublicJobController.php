<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\PublicJobResource;
use App\Models\JobPost;
use Illuminate\Http\Request;

/** Open jobs for other websites to show. No login and no key, so nothing here may identify a person. */
class PublicJobController extends Controller
{
    public function index(Request $request)
    {
        $filters = $request->validate([
            'trade' => 'nullable|string|max:20',
            'barangay' => 'nullable|integer',
            'per_page' => 'nullable|integer|min:1|max:50',
        ]);

        return PublicJobResource::collection(
            JobPost::publicFeed()->with(['trade', 'barangay'])
                ->when($filters['trade'] ?? null, fn ($q, $t) => $q->whereHas('trade', fn ($x) => $x->matching($t)))
                ->when($filters['barangay'] ?? null, fn ($q, $b) => $q->where('barangay_id', $b))
                ->paginate((int) ($filters['per_page'] ?? 20))->withQueryString()
        );
    }

    public function show(int $job)
    {
        $post = JobPost::publicFeed()->with(['trade', 'barangay'])->find($job);
        abort_unless($post, 404, 'Job not found, or no longer open.');

        return new PublicJobResource($post);
    }
}
