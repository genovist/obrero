<?php

namespace App\Http\Controllers\Employer;

use App\Http\Controllers\Controller;
use App\Models\Application;
use App\Models\Barangay;
use App\Models\JobPost;
use App\Models\Trade;
use App\Models\WorkerProfile;
use App\Services\Hiring;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** Employers: post jobs and review applicants. */
class JobPostController extends Controller
{
    public function index(Request $request)
    {
        return view('employer.posts', [
            'posts' => $request->user()->jobPosts()->with('trade', 'barangay')->withCount('applications')->latest()->get(),
        ]);
    }

    public function create(Request $request)
    {
        return view('employer.post-form', [
            'trades' => Trade::openGroups(),
            'barangays' => Barangay::options(),
            'profile' => $request->user()->employerProfile,
            'supply' => WorkerProfile::searchable()->with('trades')->get()
                ->flatMap(fn ($w) => $w->trades->pluck('id'))->countBy()->all(),
        ]);
    }

    public function store(Request $request)
    {
        $user = $request->user();
        $data = $request->validate(JobPost::rules(), JobPost::ruleMessages());

        $post = $user->jobPosts()->create($data + ['status' => 'open']);

        return redirect()->route('posts.show', $post)->with('status', 'Your job is posted. Workers who do this kind of work see it on their home screen.');
    }

    public function show(Request $request, JobPost $jobPost)
    {
        $this->authorizeOwner($request, $jobPost);

        $applications = $jobPost->applications()->with('worker.workerProfile.trades', 'worker.workerProfile.barangay')->latest()->get();

        return view('employer.post', [
            'job' => $jobPost->load('trade', 'barangay'),
            'applications' => $applications->groupBy('stage'),
            'stage' => $request->query('stage', 'new'),
        ]);
    }

    public function close(Request $request, JobPost $jobPost)
    {
        $this->authorizeOwner($request, $jobPost);
        $jobPost->update(['status' => 'closed']);

        return back()->with('status', 'Job closed. It no longer shows on the board.');
    }

    public function stage(Request $request, Application $application, Hiring $hiring)
    {
        $this->authorizeOwner($request, $application->jobPost);

        $data = $request->validate(['stage' => ['required', Rule::in(Application::STAGES)]]);
        $hiring->setStage($application, $data['stage']);

        return back();
    }

    private function authorizeOwner(Request $request, JobPost $jobPost): void
    {
        abort_unless($jobPost->employer_id === $request->user()->id, 404);
    }
}
