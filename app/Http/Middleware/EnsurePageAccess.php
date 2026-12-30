<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsurePageAccess
{
    public function handle(Request $request, Closure $next, string $page): Response
    {
        $user = $request->user();

        if (!$user || !$user->is_active) {
            abort(403, 'Akun tidak aktif atau belum login.');
        }

        if (!$user->canAccessPage($page)) {
            abort(403, 'Anda tidak memiliki akses ke halaman ini. Hubungi IT.DuaPersada.');
        }

        return $next($request);
    }
}
