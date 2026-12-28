<?php

namespace App\Http\Middleware;

use App\Models\PerfMetric;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class RecordMetrics
{
    public function handle(Request $request, Closure $next): Response
    {
        $start = microtime(true);
        $response = $next($request);
        $ms = (int) round((microtime(true) - $start) * 1000);
        try {
            PerfMetric::create([
                'method' => $request->method(), 'path' => '/'.ltrim($request->path(), '/'),
                'ms' => $ms, 'slow' => $ms > 1000,
            ]);
            // keep table bounded
            if (mt_rand(1, 50) === 1) {
                PerfMetric::where('created_at', '<', now()->subDays(7))->delete();
            }
        } catch (\Throwable) {
        }

        return $response;
    }
}
