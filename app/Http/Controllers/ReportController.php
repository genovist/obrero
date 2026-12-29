<?php

namespace App\Http\Controllers;

use App\Models\Report;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** Private reports, seen only by Obreros safety staff. */
class ReportController extends Controller
{
    public function create(Request $request, User $user)
    {
        abort_if($user->id === $request->user()->id || $user->isStaff(), 404);

        return view('reports.create', ['subject' => $user]);
    }

    public function store(Request $request, User $user)
    {
        abort_if($user->id === $request->user()->id || $user->isStaff(), 404);

        $data = $request->validate([
            'type' => ['required', Rule::in(array_keys(Report::TYPES))],
            'details' => 'nullable|string|max:2000',
        ]);

        Report::create($data + ['reporter_id' => $request->user()->id, 'subject_id' => $user->id]);

        return redirect()->route('home')->with('status', 'Thank you. Our safety team will look at this within a day. The other person is never told who reported.');
    }
}
