<?php

namespace App\Http\Middleware;

use App\Services\TenantContextService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureTenantPermission
{
    public function __construct(
        public TenantContextService $tenantContext,
    ) {}

    public function handle(Request $request, Closure $next, string ...$permissions): Response
    {
        if (! $this->tenantContext->tenant()) {
            abort(403, 'Akun tidak terhubung ke tenant aktif.');
        }

        if (! $this->tenantContext->hasAnyPermission($permissions)) {
            abort(403, 'Anda tidak memiliki izin untuk mengakses modul ini.');
        }

        return $next($request);
    }
}
