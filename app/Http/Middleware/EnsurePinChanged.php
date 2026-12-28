<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** After staff give a temporary PIN, nothing else opens until the person picks a new one. */
class EnsurePinChanged
{
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->user()?->pin_must_change) {
            return redirect()->route('pin.edit');
        }

        return $next($request);
    }
}
