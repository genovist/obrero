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

/** Approved employers (route middleware verified.profile): find verified workers and contact them. */
class WorkerDirectoryController extends Controller
{
    public function index(Request $request)
    {
        $workers = WorkerProfile::directory([
            'available' => $request->boolean('available'),
        ] + $request->only(['q', 'trade', 'barangay', 'max_rate']))->with(['trades', 'barangay'])
            ->paginate(20)->withQueryString();

        return view('employer.workers', [
            'workers' => $workers,
            'trades' => Trade::openGroups(),
            'barangays' => Barangay::options(),
        ]);
    }

    public function show(Request $request, User $worker)
    {
        $profile = WorkerProfile::searchable()->where('user_id', $worker->id)->with(['trades', 'barangay'])->firstOrFail();

        return view('employer.worker', [
            'worker' => $worker,
            'profile' => $profile,
            'photos' => $worker->documents()->where('type', 'work_photo')->get(),
            'clearance' => $worker->documents()->where('type', 'clearance')->where('status', 'cleared')->with('reviewer.barangay', 'reviewer.city')->latest('id')->first(),
            'licenses' => $worker->documents()->where('type', 'license')->where('status', 'cleared')->get(),
        ]);
    }

    public function contact(Request $request, User $worker, Sms $sms)
    {
        $employer = $request->user();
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
            "OBREROS: May mensahe ka gikan kay {$employer->publicName()}. Basaha: ".route('messages.show', $conversation));

        return redirect()->route('messages.show', $conversation);
    }
}
