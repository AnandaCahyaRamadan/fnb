<?php

namespace App\Http\Middleware;

use App\Services\SubscriptionGuardService;
use App\Services\TenantContextService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureActiveSubscription
{
    public function __construct(
        public TenantContextService $tenantContext,
        public SubscriptionGuardService $subscriptionGuard,
    ) {}

    public function handle(Request $request, Closure $next): Response
    {
        $tenant = $this->tenantContext->tenant();
        if (! $tenant) {
            return $next($request);
        }

        $evaluation = $this->subscriptionGuard->evaluate($tenant);
        if (! $evaluation['allowed']) {
            if (! $this->tenantContext->hasPermission('subscription.manage')) {
                abort(403, ($evaluation['message'] ?? 'Langganan bisnis tidak aktif.').' Hubungi Owner/Admin bisnis Anda untuk memperpanjang paket.');
            }

            return redirect()->route('subscription')->with('subscription_blocked', $evaluation['message']);
        }

        return $next($request);
    }
}
