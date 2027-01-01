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
            abort_if($request->is('api/*'), 403, 'Choose a new password on the Obreros website first.');

            return redirect()->route('password.edit');
        }

        return $next($request);
    }
}
