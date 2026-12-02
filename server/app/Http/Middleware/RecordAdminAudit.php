<?php

namespace App\Http\Middleware;

use App\Support\AdminAudit;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class RecordAdminAudit
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);
        if ($request->user()?->is_super_admin) {
            AdminAudit::record($request, 'admin.request', null, null, ['method' => $request->method(), 'path' => $request->path(), 'status' => $response->getStatusCode()]);
        }
        return $response;
    }
}
