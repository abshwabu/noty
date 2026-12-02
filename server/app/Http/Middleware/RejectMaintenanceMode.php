<?php

namespace App\Http\Middleware;

use App\Support\AdminSettings;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class RejectMaintenanceMode
{
    public function handle(Request $request, Closure $next): Response
    {
        if (AdminSettings::get('maintenance_mode', false)) return response()->json(['message' => 'Sync is temporarily paused by the server administrator. Please try again later.'], 503);
        return $next($request);
    }
}
