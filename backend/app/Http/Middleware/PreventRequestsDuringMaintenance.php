<?php

namespace App\Http\Middleware;

use App\Services\OperationalActions;
use Closure;
use Illuminate\Foundation\Http\Middleware\PreventRequestsDuringMaintenance as Middleware;

class PreventRequestsDuringMaintenance extends Middleware
{
    public function handle($request, Closure $next)
    {
        $operations = app(OperationalActions::class);
        // Only the dashboard's local maintenance mode has an operator recovery path.
        if ($operations->isLocalRequest($request) && $operations->maintenanceState() === 'managed') {
            $path = $request->path();
            $read = in_array($request->method(), ['GET', 'HEAD'], true);
            $write = $request->isMethod('POST');
            $recovery = 'api/admin/dashboard/maintenance';
            if (($read && ($path === 'sanctum/csrf-cookie' || $path === $recovery
                    || preg_match('~^'.$recovery.'/[0-9a-f-]{36}$~Di', $path)))
                || ($write && in_array($path, [$recovery, 'api/auth/local/login', 'api/auth/logout'], true))) {
                return $next($request);
            }
        }

        return parent::handle($request, $next);
    }

    /**
     * The URIs that should be reachable while maintenance mode is enabled.
     *
     * @var array<int, string>
     */
    protected $except = [
        'api/support/status',
    ];
}
