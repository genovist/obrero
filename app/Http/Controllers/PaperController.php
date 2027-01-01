<?php

namespace App\Http\Controllers;

use App\Models\Document;
use App\Models\WorkerProfile;
use App\Services\PaperStore;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** Uploading papers (bio data, clearance, ID, ...) and viewing them. */
class PaperController extends Controller
{
    public function __construct(private PaperStore $store) {}

    public function index(Request $request)
    {
        $user = $request->user();
        $profile = $user->profile();
        if (! $profile) {
            return redirect()->route('profile.edit');
        }

        $required = $user->isWorker() ? WorkerProfile::REQUIRED_PAPERS : $profile->requiredPapers();

        return view('papers.index', [
            'profile' => $profile,
            'required' => $required,
            'documents' => $user->documents()->where('status', '!=', 'deleted')->with('reviewer')->get()->groupBy('type'),
            'needsLicense' => $user->isWorker() && $profile->trades()->where('license_rule', '!=', 'none')->exists(),
        ]);
    }

    public function store(Request $request)
    {
        $user = $request->user();
        abort_if($user->isStaff() || ! $user->profile(), 403);

        $allowed = $user->isWorker()
            ? ['bio_data', 'clearance', 'valid_id', 'license', 'work_photo']
            : ['valid_id', 'clearance', 'business_permit'];

        $data = $request->validate([
            'type' => ['required', Rule::in($allowed)],
            'file' => 'required|file|mimes:jpg,jpeg,png,webp,pdf|max:8192',
            'license_number' => 'required_if:type,license|nullable|string|max:40',
            'valid_until' => 'required_if:type,license|nullable|date|after:today',
        ], ['file.max' => 'That file is too big. Take the photo again, or send a smaller one.']);

        if ($data['type'] === 'work_photo' && $user->documents()->where('type', 'work_photo')->count() >= 6) {
            return back()->withErrors(['file' => 'You can add up to 6 work photos.']);
        }

        $this->store->store($user, $data['type'], $request->file('file'), array_filter([
            'license_number' => $data['license_number'] ?? null,
            'valid_until' => $data['valid_until'] ?? null,
        ]));

        // A worker fixing a returned paper goes back into the queue.
        $profile = $user->profile();
        if ($profile->status === 'needs_fix') {
            $profile->forceFill(['status' => 'pending', 'submitted_at' => now()])->save();
        }

        return back()->with('status', Document::LABELS[$data['type']][0].' uploaded.');
    }

    public function submit(Request $request)
    {
        $user = $request->user();
        $profile = $user->profile();
        abort_unless($profile, 403);

        $required = $user->isWorker() ? WorkerProfile::REQUIRED_PAPERS : $profile->requiredPapers();
        $have = $user->documents()->whereIn('status', ['pending', 'cleared'])->pluck('type')->unique();
        $missing = collect($required)->diff($have);

        if ($missing->isNotEmpty()) {
            return back()->withErrors(['file' => 'Still missing: '.$missing->map(fn ($t) => Document::LABELS[$t][0])->join(', ').'.']);
        }

        if (in_array($profile->status, ['draft', 'needs_fix', 'rejected'], true)) {
            $profile->forceFill(['status' => 'pending', 'submitted_at' => now(), 'rejection_reason' => null])->save();
        }

        return redirect()->route('home')->with('status', 'Sent for checking. This usually takes up to two working days.');
    }

    /** Streams a paper. Owners and allowed staff only; staff views are logged. */
    public function show(Request $request, Document $document)
    {
        $user = $request->user();
        $isOwner = $document->user_id === $user->id;

        // Work photos are public to approved employers once the worker is verified.
        $publicWorkPhoto = $document->type === 'work_photo' && $document->user->isVerified() && $user->isEmployer() && $user->isVerified();

        abort_unless($isOwner || $user->canReview($document->user) || $publicWorkPhoto, 403);
        abort_if($document->path === '', 404);

        if (! $isOwner && ! $publicWorkPhoto) {
            $this->store->logView($user, $document, $request->query('reason', 'Verification queue'), $request->ip());
        }

        return response($this->store->contents($document), 200, [
            'Content-Type' => $document->mime,
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
            'Content-Disposition' => 'inline',
        ]);
    }
}
