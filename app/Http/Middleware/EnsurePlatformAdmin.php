<?php

namespace App\Http\Middleware;

use App\Services\DomainContextService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsurePlatformAdmin
{
    public function handle(Request $request, Closure $next): Response
    {
        if (app(DomainContextService::class)->isDomainLocked() || ! $request->user() || ! $request->user()->is_platform_admin) {
            abort(403, 'Akses khusus internal Platform Super Admin SaaS pada domain utama.');
        }

        return $next($request);
    }
}
