<?php

namespace App\Http\Middleware;

use App\Services\DomainContextService;
use App\Services\TenantContextService;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class ResolveDomainContext
{
    public function __construct(
        public DomainContextService $domainContext,
    ) {}

    public function handle(Request $request, Closure $next): Response
    {
        $host = strtolower($request->getHost());
        $this->domainContext->setHost($host);

        if (! $this->domainContext->isCentralHost($host)) {
            $domain = $this->domainContext->domain();

            if (! $domain || ! $domain->tenant || $domain->tenant->status !== 'active') {
                abort(404, 'Domain cabang tidak ditemukan atau sedang tidak aktif.');
            }

            if ($domain->branch_id && (! $domain->branch || ! $domain->branch->is_active)) {
                abort(404, 'Cabang pada domain ini sedang tidak aktif.');
            }

            $branch = $this->domainContext->branch();
            session([
                TenantContextService::SESSION_TENANT_ID => $domain->tenant_id,
                TenantContextService::SESSION_BRANCH_ID => $branch?->id,
            ]);

            if ($request->user()) {
                $check = $this->domainContext->userCanAccessCurrentDomain($request->user());
                if (! $check['allowed']) {
                    Auth::logout();
                    $request->session()->invalidate();
                    $request->session()->regenerateToken();

                    return redirect()->route('login')->withErrors([
                        'email' => $check['reason'],
                    ]);
                }
            }
        }

        return $next($request);
    }
}
