<?php

namespace App\Services;

use App\Models\Branch;
use App\Models\Domain;
use App\Models\Tenant;
use App\Models\User;
use App\Models\UserRole;

class DomainContextService
{
    private ?Domain $resolvedDomain = null;

    private ?string $resolvedHost = null;

    public function setHost(string $host): void
    {
        $normalized = strtolower(trim($host));
        $this->resolvedHost = $normalized;

        if ($this->isCentralHost($normalized)) {
            $this->resolvedDomain = null;

            return;
        }

        $this->resolvedDomain = Domain::query()
            ->with(['tenant', 'branch'])
            ->where('domain', $normalized)
            ->where('is_active', true)
            ->first();
    }

    public function reset(): void
    {
        $this->resolvedDomain = null;
        $this->resolvedHost = null;
    }

    public function host(): ?string
    {
        return $this->resolvedHost;
    }

    public function isCentralHost(string $host): bool
    {
        $normalized = strtolower(trim($host));
        $appHost = strtolower((string) parse_url((string) config('app.url'), PHP_URL_HOST));

        $centralHosts = array_filter(array_unique([
            'localhost',
            '127.0.0.1',
            '::1',
            'sajipos.localhost',
            'sajipos.test',
            $appHost,
        ]));

        return in_array($normalized, $centralHosts, true);
    }

    public function domain(): ?Domain
    {
        return $this->resolvedDomain;
    }

    public function isDomainLocked(): bool
    {
        return $this->resolvedDomain !== null;
    }

    public function tenant(): ?Tenant
    {
        return $this->resolvedDomain?->tenant;
    }

    public function branch(): ?Branch
    {
        if (! $this->resolvedDomain) {
            return null;
        }

        if ($this->resolvedDomain->branch) {
            return $this->resolvedDomain->branch;
        }

        return Branch::query()
            ->where('tenant_id', $this->resolvedDomain->tenant_id)
            ->where('is_active', true)
            ->orderByDesc('is_default')
            ->orderBy('id')
            ->first();
    }

    /**
     * Validate whether a user is allowed to log in and operate on the current domain.
     *
     * @return array{allowed: bool, reason: string|null}
     */
    public function userCanAccessCurrentDomain(User $user): array
    {
        if (! $user->is_active) {
            return ['allowed' => false, 'reason' => 'Akun pengguna tidak aktif.'];
        }

        if (! $this->resolvedDomain) {
            return ['allowed' => true, 'reason' => null];
        }

        $tenant = $this->resolvedDomain->tenant;
        if (! $tenant || $tenant->status !== 'active') {
            return ['allowed' => false, 'reason' => 'Bisnis pada domain ini sedang tidak aktif.'];
        }

        $belongsToTenant = $user->tenants()
            ->wherePivot('status', 'active')
            ->where('tenants.id', $tenant->id)
            ->exists();

        if (! $belongsToTenant) {
            return [
                'allowed' => false,
                'reason' => "Akun ini tidak terdaftar pada bisnis {$tenant->name}. Login hanya diizinkan untuk pengguna {$tenant->name}.",
            ];
        }

        $branch = $this->branch();
        if ($this->resolvedDomain->branch_id && $branch) {
            $roles = UserRole::query()
                ->where('user_id', $user->id)
                ->where('tenant_id', $tenant->id)
                ->get();

            if ($roles->isNotEmpty()) {
                $hasAccess = $roles->contains(fn (UserRole $ur): bool => $ur->branch_id === null || $ur->branch_id === $branch->id);
                if (! $hasAccess) {
                    return [
                        'allowed' => false,
                        'reason' => "Akun Anda tidak memiliki akses ke {$branch->name} ({$branch->code}).",
                    ];
                }
            }
        }

        return ['allowed' => true, 'reason' => null];
    }
}
