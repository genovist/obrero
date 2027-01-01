<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/** route middleware: role:worker, role:employer, role:staff, role:staff,super_admin */
class EnsureRole
{
    public function handle(Request $request, Closure $next, string $role, ?string $staffRole = null): Response
    {
        $user = $request->user();

        if ($user->status !== 'active') {
            // The app has a token, not a session to close.
            abort_if($request->is('api/*'), 403, 'Your account is suspended. Call the Obreros safety team for help.');

            Auth::logout();
            $request->session()->invalidate();

            return redirect()->route('login')->with('error', 'Your account is suspended. Call the Obreros safety team for help.');
        }

        abort_unless($user->role === $role, 403);
        abort_if($staffRole && $user->staff_role !== $staffRole, 403);

        return $next($request);
    }
}
