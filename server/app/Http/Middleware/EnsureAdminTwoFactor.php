<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureAdminTwoFactor
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        if (!$user || !$user->is_super_admin) return $next($request);
        if ($request->is('admin/2fa') || $request->is('admin/2fa/*')) return $next($request);
        $verifiedAt = $request->session()->get('admin_2fa_verified_at');
        if (!$verifiedAt || now()->diffInMinutes($verifiedAt) >= config('sync.admin_session_lifetime', 30)) {
            $request->session()->forget(['admin_2fa_verified', 'admin_2fa_verified_at']);
            return redirect('/admin/2fa');
        }
        return $next($request);
    }
}
