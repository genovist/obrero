<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** route middleware "verified.profile": only people whose papers were approved by their barangay, city or Obreros. */
class EnsureVerified
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user->isVerified()) {
            $message = $user->isEmployer()
                ? 'Your account must be approved first. After that you can see workers and post jobs.'
                : 'Your papers must be approved before you can apply for a job.';

            if ($request->is('api/*') || $request->expectsJson()) {
                return response()->json(['message' => $message, 'code' => 'not_verified'], 403);
            }

            return redirect()->route('home')->with('error', $message);
        }

        return $next($request);
    }
}
