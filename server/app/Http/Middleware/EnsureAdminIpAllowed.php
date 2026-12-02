<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureAdminIpAllowed
{
    public function handle(Request $request, Closure $next): Response
    {
        $allowlist = config('sync.admin_ip_allowlist', []);
        if ($allowlist !== [] && !in_array($request->ip(), $allowlist, true)) abort(403, 'This administrator address is not allowed.');
        return $next($request);
    }
}
