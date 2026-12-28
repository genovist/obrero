<?php

namespace App\Http\Controllers;

use App\Models\Application;
use App\Models\Barangay;
use App\Models\JobPost;
use App\Models\Trade;
use App\Models\WorkerProfile;
use Illuminate\Http\Request;

class HomeController extends Controller
{
    public function landing(Request $request)
    {
        if ($request->user()) {
            return redirect()->route('home');
        }

        return view('landing', [
            'verifiedWorkers' => WorkerProfile::searchable()->count(),
            'barangays' => Barangay::count(),
            'openJobs' => JobPost::where('status', 'open')->count(),
            'trades' => Trade::grouped(),
            'featured' => WorkerProfile::searchable()->with(['trades', 'barangay'])->inRandomOrder()->limit(3)->get(),
        ]);
    }

    /** Each side's home screen. */
    public function home(Request $request)
    {
        $user = $request->user();

        if ($user->isStaff()) {
            return redirect()->route('admin.queue');
        }

        if (! $user->profile()) {
            return redirect()->route('profile.edit');
        }

        if ($user->isEmployer()) {
            return view('employer.home', [
                'profile' => $user->employerProfile,
                'posts' => $user->jobPosts()->withCount('applications')->latest()->limit(5)->get(),
            ]);
        }

        $profile = $user->workerProfile->load('trades', 'barangay');
        $tradeIds = $profile->trades->pluck('id');

        return view('worker.home', [
            'profile' => $profile,
            'papers' => $user->documents()->whereIn('type', WorkerProfile::REQUIRED_PAPERS)->get()->keyBy('type'),
            'jobs' => JobPost::board()->with(['trade', 'barangay', 'employer.employerProfile'])
                ->when($tradeIds->isNotEmpty(), fn ($q) => $q->whereIn('trade_id', $tradeIds))
                ->limit(10)->get(),
            'applied' => Application::where('worker_id', $user->id)->pluck('job_post_id')->all(),
        ]);
    }

    public function about()
    {
        return view('pages.about', ['trades' => Trade::grouped()]);
    }

    public function safety()
    {
        return view('pages.safety');
    }

    public function privacy()
    {
        return view('pages.privacy');
    }

    public function terms()
    {
        return view('pages.terms');
    }
}
