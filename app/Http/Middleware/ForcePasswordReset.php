<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class ForcePasswordReset
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        if ($user && $user->passwordExpired()
            && ! $request->routeIs('password.change', 'password.change.post', 'logout')) {
            return redirect()->route('password.change')->with('error', 'You must set a new password.');
        }

        return $next($request);
    }
}
