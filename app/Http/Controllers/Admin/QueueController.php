<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AccessLog;
use App\Models\Document;
use App\Models\EmployerProfile;
use App\Models\User;
use App\Models\WorkerProfile;
use App\Services\Sms\Sms;
use Illuminate\Http\Request;

/** Staff: the verification queue. Obreros staff see everyone; city and barangay staff see their own area. */
class QueueController extends Controller
{
    public function index(Request $request)
    {
        $tab = $request->query('tab', 'workers');

        $query = $tab === 'employers' ? EmployerProfile::query() : WorkerProfile::query()->with('trades');
        $status = $request->query('status', 'pending');
        $mine = fn ($q) => $q->whereHas('user', fn ($u) => $u->reviewableBy($request->user()));

        return view('admin.queue', [
            'tab' => $tab,
            'status' => $status,
            'profiles' => $query->with(['user.documents', 'barangay'])->where('status', $status)->tap($mine)->oldest('submitted_at')->paginate(30)->withQueryString(),
            'counts' => [
                'workers' => WorkerProfile::where('status', 'pending')->tap($mine)->count(),
                'employers' => EmployerProfile::where('status', 'pending')->tap($mine)->count(),
                'verified' => WorkerProfile::where('status', 'verified')->tap($mine)->count(),
                'needs_fix' => WorkerProfile::where('status', 'needs_fix')->tap($mine)->count() + EmployerProfile::where('status', 'needs_fix')->tap($mine)->count(),
            ],
        ]);
    }

    public function show(Request $request, User $user)
    {
        abort_unless($request->user()->canReview($user), 403);
        $profile = $user->profile();
        abort_unless($profile, 404);

        return view('admin.review', [
            'subject' => $user,
            'profile' => $profile->load('barangay'),
            'documents' => $user->documents()->where('status', '!=', 'deleted')->with('reviewer')->get(),
            'required' => $user->isWorker() ? WorkerProfile::REQUIRED_PAPERS : $profile->requiredPapers(),
        ]);
    }

    public function reviewDocument(Request $request, Document $document, Sms $sms)
    {
        abort_unless($request->user()->canReview($document->user), 403);

        $data = $request->validate([
            'decision' => 'required|in:cleared,returned',
            'reason' => 'required_if:decision,returned|nullable|string|max:300',
        ]);

        $document->forceFill([
            'status' => $data['decision'],
            'reason' => $data['decision'] === 'returned' ? $data['reason'] : null,
            'reviewed_by' => $request->user()->id,
            'reviewed_at' => now(),
        ])->save();

        if ($data['decision'] === 'returned') {
            $profile = $document->user->profile();
            if ($profile && in_array($profile->status, ['pending', 'verified'], true) && $document->type !== 'work_photo') {
                $profile->forceFill(['status' => 'needs_fix'])->save();
            }
            $sms->send($document->user->phone, 'paper_returned',
                "OBREROS: Kinahanglan sang bag-o nga litrato sang imo {$document->label()}. Rason: {$data['reason']}. Buksi ang Obreros para mag-upload liwat.");
        }

        return back()->with('status', $document->label().($data['decision'] === 'cleared' ? ' cleared.' : ' returned.'));
    }

    public function approve(Request $request, User $user, Sms $sms)
    {
        abort_unless($request->user()->canReview($user), 403);
        $profile = $user->profile();
        abort_unless($profile, 404);

        $required = $user->isWorker() ? WorkerProfile::REQUIRED_PAPERS : $profile->requiredPapers();
        $cleared = $user->documents()->where('status', 'cleared')->pluck('type')->unique();
        $missing = collect($required)->diff($cleared);

        if ($missing->isNotEmpty()) {
            return back()->withErrors(['approve' => 'Clear every required paper first. Not cleared: '
                .$missing->map(fn ($t) => Document::LABELS[$t][0])->join(', ').'.']);
        }

        $profile->forceFill([
            'status' => 'verified', 'verified_at' => now(), 'verified_by' => $request->user()->id, 'rejection_reason' => null,
        ])->save();

        $sms->send($user->phone, 'verified', $user->isWorker()
            ? 'OBREROS: Verified ka na! Makita ka na sang mga employer. Siguruha nga naka-ON ang "Available for work".'
            : 'OBREROS: Verified ka na! Pwede ka na mag-post sang obra kag mag-message sa mga trabahador.');

        return redirect()->route('admin.queue', ['tab' => $user->isWorker() ? 'workers' : 'employers'])
            ->with('status', $user->publicName().' is verified.');
    }

    public function reject(Request $request, User $user, Sms $sms)
    {
        abort_unless($request->user()->canReview($user), 403);
        $profile = $user->profile();
        abort_unless($profile, 404);

        $data = $request->validate(['reason' => 'required|string|max:300']);
        $profile->forceFill(['status' => 'rejected', 'rejection_reason' => $data['reason']])->save();

        $sms->send($user->phone, 'rejected', "OBREROS: Indi namon ma-verify ang imo account. Rason: {$data['reason']}. Para sa bulig, kadto sa Obreros.");

        return redirect()->route('admin.queue')->with('status', 'Rejected, and the reason was sent by SMS.');
    }

    public function log(Request $request)
    {
        abort_unless($request->user()->staff_role === 'super_admin', 403);

        return view('admin.log', [
            'entries' => AccessLog::with(['viewer', 'subject', 'document'])->latest('created_at')->paginate(50),
        ]);
    }
}
