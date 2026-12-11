<?php

namespace App\Http\Middleware;

use App\Models\Setting;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureAppNotInMaintenance
{
    /**
     * Block non-admin users while maintenance mode is enabled in System Settings.
     */
    public function handle(Request $request, Closure $next): Response
    {
        if (! Setting::get('maintenance.enabled', false)) {
            return $next($request);
        }

        $user = $request->user();

        // Guests still reach the login page; administrators retain full access.
        if (! $user || $user->isAdministrator() || $request->routeIs('settings.*')) {
            return $next($request);
        }

        if ($request->expectsJson()) {
            return response()->json([
                'message' => (string) Setting::get('maintenance.message'),
            ], 503);
        }

        return response()->view('errors.maintenance', [
            'message' => (string) Setting::get('maintenance.message'),
        ], 503);
    }
}
