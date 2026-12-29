<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** After staff give a temporary password, nothing else opens until the person picks a new one. */
class EnsurePasswordChanged
{
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->user()?->password_must_change) {
            return redirect()->route('password.edit');
        }

        return $next($request);
    }
}
