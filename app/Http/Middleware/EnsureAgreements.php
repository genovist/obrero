<?php

namespace App\Http\Middleware;

use App\Services\Agreements;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Nothing else opens until the person accepts the current terms and privacy notice. */
class EnsureAgreements
{
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->user() && Agreements::needed($request->user())) {
            if ($request->is('api/*') || $request->expectsJson()) {
                return response()->json(['message' => 'Accept the current terms and privacy notice on the website first.', 'code' => 'agreements_needed'], 403);
            }

            return redirect()->guest(route('agreements.show'));
        }

        return $next($request);
    }
}
