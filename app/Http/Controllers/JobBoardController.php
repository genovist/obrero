<?php

namespace App\Http\Controllers;

use App\Models\Application;
use App\Models\Barangay;
use App\Models\JobPost;
use App\Models\Trade;
use App\Services\Hiring;
use Illuminate\Http\Request;

/** The job board, for workers. */
class JobBoardController extends Controller
{
    public function index(Request $request)
    {
        $jobs = JobPost::board()->with(['trade', 'barangay', 'employer.employerProfile'])
            ->when($request->query('trade'), fn ($q, $t) => $q->whereHas('trade', fn ($x) => $x->matching($t)))
            ->when($request->query('barangay'), fn ($q, $b) => $q->where('barangay_id', $b))
            ->paginate(20)->withQueryString();

        return view('jobs.index', [
            'jobs' => $jobs,
            'trades' => Trade::openGroups(),
            'barangays' => Barangay::options(),
            'applied' => Application::where('worker_id', $request->user()->id)->pluck('job_post_id')->all(),
        ]);
    }

    public function show(Request $request, JobPost $jobPost)
    {
        abort_unless($jobPost->isVisibleTo($request->user()), 404);

        return view('jobs.show', [
            'job' => $jobPost->load('trade', 'barangay', 'employer.employerProfile'),
            'application' => $jobPost->applications()->where('worker_id', $request->user()->id)->first(),
        ]);
    }

    public function apply(Request $request, JobPost $jobPost, Hiring $hiring)
    {
        $hiring->apply($jobPost, $request->user());

        return back()->with('status', 'You applied. The employer can now see your profile and message you.');
    }
}
