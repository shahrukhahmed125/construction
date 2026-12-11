<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Module-level role gate. Data scoping (project/site isolation) is enforced
 * inside controllers; this middleware only blocks roles that may not enter
 * a module at all.
 */
class EnsureModuleAccess
{
    /**
     * Route-name prefix => roles allowed to access the module.
     * Modules not listed are open to every authenticated role.
     *
     * @var array<string, array<int, string>>
     */
    private const MODULE_ROLES = [
        'users.' => ['Administrator'],
        'settings.' => ['Administrator'],
        'approvals.' => ['Administrator', 'HOD', 'Project Manager'],
        'reports.' => ['Administrator', 'HOD', 'Project Manager'],
        'reports.progress' => ['Administrator', 'HOD', 'Project Manager'],
        'export.' => ['Administrator', 'HOD', 'Project Manager'],
        // Ledger views are for upper roles only.
        'demands.ledger' => ['Administrator', 'HOD', 'Project Manager'],
        'utilizations.ledger' => ['Administrator', 'HOD', 'Project Manager'],
        // Site Managers operate Demands, Utilizations, and Requests.
        'projects.' => ['Administrator', 'HOD', 'Project Manager'],
        'sites.' => ['Administrator', 'HOD', 'Project Manager'],
        'daily-logs.' => ['Administrator', 'HOD', 'Project Manager'],
        'requests.' => ['Administrator', 'HOD', 'Project Manager', 'Site Manager'],
        'media.' => ['Administrator', 'HOD', 'Project Manager'],
        'documents.' => ['Administrator', 'HOD', 'Project Manager'],
        'stages.' => ['Administrator', 'HOD', 'Project Manager'],
        'timelines.' => ['Administrator', 'HOD', 'Project Manager'],
    ];

    public function handle(Request $request, Closure $next): Response
    {
        $routeName = (string) $request->route()?->getName();

        foreach (self::MODULE_ROLES as $prefix => $roles) {
            if (str_starts_with($routeName, $prefix)) {
                abort_unless($request->user()?->hasRole(...$roles), 403);

                return $next($request);
            }
        }

        return $next($request);
    }
}
