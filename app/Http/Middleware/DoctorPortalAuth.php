<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class DoctorPortalAuth
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! Auth::guard('doctor')->check()) {
            return redirect()->route('doctor.login');
        }

        return $next($request);
    }
}
