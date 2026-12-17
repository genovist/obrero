<?php

namespace App\Http\Controllers\Employer;

use App\Http\Controllers\Controller;
use App\Models\Barangay;
use App\Models\Conversation;
use App\Models\Trade;
use App\Models\User;
use App\Models\WorkerProfile;
use App\Services\ScamCheck;
use App\Services\Sms\Sms;
use Illuminate\Http\Request;

/** Employers: find verified workers and contact them. */
class WorkerDirectoryController extends Controller
{
    public function index(Request $request)
    {
        $q = trim((string) $request->query('q'));

        $workers = WorkerProfile::searchable()->with(['trades', 'barangay'])
            ->when($request->query('trade'), fn ($w, $t) => $w->whereHas('trades', fn ($x) => $x->where('trades.id', $t)))
            ->when($request->query('barangay'), fn ($w, $b) => $w->where('barangay_id', $b))
            ->when($request->query('max_rate'), fn ($w, $r) => $w->where('daily_rate', '<=', (int) $r))
            ->when($request->boolean('available'), fn ($w) => $w->where('available', true))
            ->when($q !== '', fn ($w) => $w->where(fn ($x) => $x
                ->whereHas('trades', fn ($t) => $t->where('name', 'like', "%{$q}%")->orWhere('name_hil', 'like', "%{$q}%"))
                ->orWhereHas('barangay', fn ($b) => $b->where('name', 'like', "%{$q}%")->orWhere('alias', 'like', "%{$q}%"))
                ->orWhere('about', 'like', "%{$q}%")))
            ->orderByDesc('available')->orderByDesc('years_experience')
            ->paginate(20)->withQueryString();

        return view('employer.workers', [
            'workers' => $workers,
            'trades' => Trade::options(),
            'barangays' => Barangay::options(),
            'canContact' => $request->user()->isVerified(),
        ]);
    }

    public function show(Request $request, User $worker)
    {
        $profile = WorkerProfile::searchable()->where('user_id', $worker->id)->with(['trades', 'barangay'])->firstOrFail();

        return view('employer.worker', [
            'worker' => $worker,
            'profile' => $profile,
            'photos' => $worker->documents()->where('type', 'work_photo')->get(),
            'licenses' => $worker->documents()->where('type', 'license')->where('status', 'cleared')->get(),
            'canContact' => $request->user()->isVerified(),
        ]);
    }

    public function contact(Request $request, User $worker, Sms $sms)
    {
        $employer = $request->user();
        abort_unless($employer->isVerified(), 403, 'You can message workers once your papers are verified.');
        WorkerProfile::searchable()->where('user_id', $worker->id)->firstOrFail();

        $data = $request->validate(['body' => 'required|string|max:1000']);

        $conversation = Conversation::firstOrCreate(['employer_id' => $employer->id, 'worker_id' => $worker->id]);
        $conversation->messages()->create([
            'sender_id' => $employer->id,
            'body' => $data['body'],
            'scam_warning' => ScamCheck::looksLikeFee($data['body']),
        ]);
        $conversation->update(['last_message_at' => now()]);

        $sms->send($worker->phone, 'message',
            "OBRERO: May mensahe ka gikan kay {$employer->publicName()}. Basaha: ".route('messages.show', $conversation));

        return redirect()->route('messages.show', $conversation);
    }
}
