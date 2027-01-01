<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\HireJobResource;
use App\Http\Resources\WorkerResource;
use App\Models\Application;
use App\Models\JobPost;
use App\Models\WorkerProfile;
use App\Services\Hiring;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** Employers: find verified workers, post jobs and decide on applicants. Same rules as the website's /hire pages. */
class HireController extends Controller
{
    private const APPLICANTS = ['trade', 'barangay', 'applications.worker.workerProfile.trades', 'applications.worker.workerProfile.barangay'];

    public function workers(Request $request)
    {
        $filters = $request->validate([
            'q' => 'nullable|string|max:100',
            'trade' => 'nullable|string|max:20',
            'barangay' => 'nullable|integer',
            'max_rate' => 'nullable|integer',
            'available' => 'nullable|in:0,1,true,false',
        ]);

        return WorkerResource::collection(
            WorkerProfile::directory(['available' => $request->boolean('available')] + $filters)
                ->with(['trades', 'barangay'])->paginate(20)->withQueryString()
        );
    }

    public function worker(int $worker)
    {
        $profile = WorkerProfile::searchable()->where('user_id', $worker)->with(['trades', 'barangay', 'verifier.barangay', 'verifier.city'])->first();
        abort_unless($profile, 404, 'Worker not found.');

        return (new WorkerResource($profile))->detailed();
    }

    public function jobs(Request $request)
    {
        return HireJobResource::collection(
            $request->user()->jobPosts()->with('trade', 'barangay')->withCount('applications')->latest()->paginate(20)
        );
    }

    public function job(Request $request, int $job)
    {
        return new HireJobResource($this->own($request, $job)->load(self::APPLICANTS)->loadCount('applications'));
    }

    public function post(Request $request)
    {
        $data = $request->validate(JobPost::rules(), JobPost::ruleMessages());
        $post = $request->user()->jobPosts()->create($data + ['status' => 'open']);

        return (new HireJobResource($post->load('trade', 'barangay')->loadCount('applications')))->response()->setStatusCode(201);
    }

    public function close(Request $request, int $job)
    {
        $post = $this->own($request, $job);
        $post->update(['status' => 'closed']);

        return new HireJobResource($post->load('trade', 'barangay')->loadCount('applications'));
    }

    /** Answers with the whole job, since agreeing on the last worker closes it. */
    public function stage(Request $request, Hiring $hiring, int $application)
    {
        $found = Application::find($application);
        abort_unless($found?->jobPost->employer_id === $request->user()->id, 404, 'Application not found.');

        $hiring->setStage($found, $request->validate(['stage' => ['required', Rule::in(Application::STAGES)]])['stage']);

        return $this->job($request, $found->job_post_id);
    }

    private function own(Request $request, int $job): JobPost
    {
        $post = $request->user()->jobPosts()->find($job);
        abort_unless($post, 404, 'Job not found.');

        return $post;
    }
}
