<?php

namespace App\Http\Controllers;

use App\Models\Conversation;
use App\Services\ScamCheck;
use App\Services\Sms\Sms;
use Illuminate\Http\Request;

class MessageController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();

        return view('messages.index', [
            'conversations' => Conversation::where($user->isEmployer() ? 'employer_id' : 'worker_id', $user->id)
                ->with(['employer.employerProfile', 'worker.workerProfile', 'messages'])
                ->orderByDesc('last_message_at')->get(),
        ]);
    }

    public function show(Request $request, Conversation $conversation)
    {
        $user = $request->user();
        abort_unless($conversation->includes($user), 404);

        $conversation->messages()->where('sender_id', '!=', $user->id)->whereNull('read_at')->update(['read_at' => now()]);

        return view('messages.show', [
            'conversation' => $conversation->load('messages'),
            'other' => $conversation->otherParty($user),
        ]);
    }

    public function store(Request $request, Conversation $conversation, Sms $sms)
    {
        $user = $request->user();
        abort_unless($conversation->includes($user), 404);

        $data = $request->validate(['body' => 'required|string|max:1000']);

        $conversation->messages()->create([
            'sender_id' => $user->id,
            'body' => $data['body'],
            'scam_warning' => $user->isEmployer() && ScamCheck::looksLikeFee($data['body']),
        ]);
        $previous = $conversation->last_message_at;
        $conversation->update(['last_message_at' => now()]);

        // Text the other side only if the chat had gone quiet, to keep SMS costs down.
        if (! $previous || $previous->lt(now()->subHour())) {
            $other = $conversation->otherParty($user);
            $sms->send($other->phone, 'message',
                "OBREROS: May bag-o nga mensahe gikan kay {$user->publicName()}. Basaha: ".route('messages.show', $conversation));
        }

        return back();
    }

    /** Only the worker can share their number, and only when they choose to. */
    public function shareNumber(Request $request, Conversation $conversation)
    {
        abort_unless($conversation->worker_id === $request->user()->id, 403);
        $conversation->update(['number_shared' => true]);

        return back()->with('status', 'Your number is now shown to this employer.');
    }
}
