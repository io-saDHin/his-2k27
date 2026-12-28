<?php

namespace App\Http\Middleware;

use App\Models\Setting;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class SessionTimeout
{
    public function handle(Request $request, Closure $next): Response
    {
        $minutes = (int) Setting::get('security.session_timeout_minutes', 120);
        if ($minutes > 0 && $request->user()) {
            $last = $request->session()->get('last_activity_at');
            if ($last && now()->timestamp - $last > $minutes * 60) {
                Auth::logout();
                $request->session()->invalidate();
                $request->session()->regenerateToken();

                return redirect()->route('login')->withErrors(['email' => 'Session expired. Please log in again.']);
            }
            $request->session()->put('last_activity_at', now()->timestamp);
        }

        return $next($request);
    }
}
