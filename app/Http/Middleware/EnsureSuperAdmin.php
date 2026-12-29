<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureSuperAdmin
{
    /**
     * Hanya superadmin yang boleh mengelola pengguna dan checklist fitur.
     */
    public function handle(Request $request, Closure $next): Response
    {
        if (! $request->user()?->isSuperAdmin()) {
            abort(403, 'Halaman ini hanya dapat diakses oleh superadmin.');
        }

        return $next($request);
    }
}
