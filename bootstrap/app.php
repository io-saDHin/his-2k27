<?php

use App\Http\Middleware\CheckPermission;
use App\Http\Middleware\DoctorPortalAuth;
use App\Http\Middleware\ForcePasswordReset;
use App\Http\Middleware\IpWhitelist;
use App\Http\Middleware\PortalAuth;
use App\Http\Middleware\RecordMetrics;
use App\Http\Middleware\SessionTimeout;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->web(append: [
            RecordMetrics::class,
        ]);
        $middleware->alias([
            'permission' => CheckPermission::class,
            'force.reset' => ForcePasswordReset::class,
            'ip.whitelist' => IpWhitelist::class,
            'session.timeout' => SessionTimeout::class,
            'portal' => PortalAuth::class,
            'doctor.portal' => DoctorPortalAuth::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
