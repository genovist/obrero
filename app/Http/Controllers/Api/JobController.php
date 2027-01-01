<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\JobPostResource;
use App\Models\JobPost;
use App\Models\User;
use App\Services\Hiring;
use Illuminate\Http\Request;

/** The job board, for workers: same jobs, order and filters as JobBoardController. */
class JobController extends Controller
{
    public function index(Request $request)
    {
        $filters = $request->validate([
            'trade' => 'nullable|string|max:20',
            'barangay' => 'nullable|integer',
        ]);

        return JobPostResource::collection(
            JobPost::board()->with($this->relations($request->user()))
                ->when($filters['trade'] ?? null, fn ($q, $t) => $q->whereHas('trade', fn ($x) => $x->matching($t)))
                ->when($filters['barangay'] ?? null, fn ($q, $b) => $q->where('barangay_id', $b))
                ->paginate(20)->withQueryString()
        );
    }

    public function show(Request $request, int $job)
    {
        $post = JobPost::with($this->relations($request->user()))->find($job);
        abort_unless($post?->isVisibleTo($request->user()), 404, 'Job not found.');

        return new JobPostResource($post);
    }

    public function apply(Request $request, Hiring $hiring, int $job)
    {
        $post = JobPost::find($job);
        abort_unless($post, 404, 'Job not found.');
        $hiring->apply($post, $request->user());

        return $this->show($request, $job);
    }

    /** Only this worker's own application is loaded, never other applicants. */
    private function relations(User $worker): array
    {
        return ['trade', 'barangay', 'employer.employerProfile', 'applications' => fn ($q) => $q->where('worker_id', $worker->id)];
    }
}
