<?php

namespace App\Http\Middleware;

use App\Services\FeatureAccess;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureFeatureEnabled
{
    public function __construct(private readonly FeatureAccess $features) {}

    /**
     * Pastikan pengguna memiliki seluruh fitur yang diminta.
     */
    public function handle(Request $request, Closure $next, string ...$codes): Response
    {
        foreach ($codes as $code) {
            if (! $this->features->allows($request->user(), $code)) {
                abort(403, 'Anda tidak memiliki akses ke fitur ini. Hubungi superadmin untuk mengatur hak akses.');
            }
        }

        return $next($request);
    }
}
