<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class CheckPermission
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        if (! $user) {
            return $next($request);
        }
        if ($user->isSuperAdmin() || ! $user->role_id) {
            // users without a role keep legacy full access until roles are assigned
            return $next($request);
        }

        $module = $request->route('module');
        $action = match ($request->route()->getName()) {
            'his.create', 'his.store' => 'add',
            'his.edit', 'his.update' => 'edit',
            'his.destroy' => 'delete',
            'his.print' => 'report',
            default => 'view',
        };

        abort_unless($user->canModule((string) $module, $action), 403,
            "No {$action} permission on {$module}.");

        return $next($request);
    }
}
