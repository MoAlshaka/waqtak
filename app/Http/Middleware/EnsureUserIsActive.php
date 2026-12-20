<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureUserIsActive
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user && ! $user->isActive()) {
            if ($request->expectsJson() || $request->is('api/*')) {
                return response()->json(['message' => 'This account is suspended.'], 403);
            }

            auth()->logout();

            return redirect()->route('login')->withErrors([
                'email' => __('Your account is suspended. Contact the administrator.'),
            ]);
        }

        return $next($request);
    }
}
