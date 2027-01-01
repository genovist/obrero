<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Services\Agreements;
use Illuminate\Http\Request;

/** Accept the terms and privacy notice again after they change. */
class AgreementController extends Controller
{
    public function show(Request $request)
    {
        return Agreements::needed($request->user())
            ? view('auth.agreements', ['role' => $request->user()->role])
            : redirect()->route('home');
    }

    public function store(Request $request)
    {
        $request->validate(['terms' => 'accepted', 'consent' => 'accepted'], ['*.accepted' => 'Tick both boxes to continue.']);
        if (Agreements::needed($request->user())) {
            Agreements::record($request->user());
        }

        return redirect()->intended(route('home'));
    }
}
