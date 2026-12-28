<?php

namespace App\Http\Middleware;

use App\Models\Setting;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class IpWhitelist
{
    public function handle(Request $request, Closure $next): Response
    {
        $list = trim((string) Setting::get('security.ip_whitelist', ''));
        if ($list === '') {
            return $next($request);
        }
        $allowed = array_filter(array_map('trim', explode(',', $list)));
        abort_unless(in_array($request->ip(), $allowed, true), 403, 'IP not whitelisted for admin access.');

        return $next($request);
    }
}
