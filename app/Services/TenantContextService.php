<?php

namespace App\Services;

use App\Models\Branch;
use App\Models\Tenant;
use App\Models\User;
use App\Models\UserRole;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;

class TenantContextService
{
    public const SESSION_TENANT_ID = 'active_tenant_id';

    public const SESSION_BRANCH_ID = 'active_branch_id';

    /** @var array<string, array<int, string>> */
    private array $permissionCache = [];

    private bool $isOwnerCached = false;

    private ?string $ownerCacheKey = null;

    private ?Tenant $cachedTenant = null;

    private ?int $cachedTenantUserId = null;

    private ?Branch $cachedBranch = null;

    private ?int $cachedBranchTenantId = null;

    /** @var Collection<int, Branch>|null */
    private ?Collection $cachedBranches = null;

    private ?int $cachedBranchesKey = null;

    public function __construct(
        public DomainContextService $domainContext,
    ) {}

    public function user(): ?User
    {
        return Auth::user();
    }

    public function tenant(): ?Tenant
    {
        $user = $this->user();
        if (! $user) {
            return null;
        }

        if ($this->cachedTenant !== null && $this->cachedTenantUserId === $user->id) {
            return $this->cachedTenant;
        }

        if ($this->domainContext->isDomainLocked()) {
            $domainTenant = $this->domainContext->tenant();
            if ($domainTenant && $this->domainContext->userCanAccessCurrentDomain($user)['allowed']) {
                session([self::SESSION_TENANT_ID => $domainTenant->id]);
                $this->cachedTenant = $domainTenant;
                $this->cachedTenantUserId = $user->id;

                return $domainTenant;
            }

            return null;
        }

        $tenantId = session(self::SESSION_TENANT_ID);

        if ($tenantId) {
            $tenant = $user->tenants()
                ->wherePivot('status', 'active')
                ->where('tenants.id', $tenantId)
                ->first();

            if ($tenant) {
                $this->cachedTenant = $tenant;
                $this->cachedTenantUserId = $user->id;

                return $tenant;
            }
        }

        $tenant = $user->tenants()
            ->wherePivot('status', 'active')
            ->orderBy('tenants.id')
            ->first();

        if ($tenant) {
            session([self::SESSION_TENANT_ID => $tenant->id]);
            $this->cachedTenant = $tenant;
            $this->cachedTenantUserId = $user->id;
        }

        return $tenant;
    }

    public function tenantId(): ?int
    {
        return $this->tenant()?->id;
    }

    public function branch(): ?Branch
    {
        $tenant = $this->tenant();
        if (! $tenant) {
            return null;
        }

        if ($this->domainContext->isDomainLocked() && $this->domainContext->domain()?->branch_id) {
            $domainBranch = $this->domainContext->branch();
            if ($domainBranch) {
                session([self::SESSION_BRANCH_ID => $domainBranch->id]);

                return $domainBranch;
            }
        }

        $branches = $this->accessibleBranches();
        if ($branches->isEmpty()) {
            return null;
        }

        $branchId = session(self::SESSION_BRANCH_ID);
        if ($branchId) {
            $selected = $branches->firstWhere('id', (int) $branchId);
            if ($selected) {
                return $selected;
            }
        }

        $defaultBranch = $branches->firstWhere('is_default', true) ?? $branches->first();
        if ($defaultBranch) {
            session([self::SESSION_BRANCH_ID => $defaultBranch->id]);
        }

        return $defaultBranch;
    }

    public function branchId(): ?int
    {
        return $this->branch()?->id;
    }

    public function switchTenant(int $tenantId): bool
    {
        if ($this->domainContext->isDomainLocked()) {
            return false;
        }

        $user = $this->user();
        if (! $user) {
            return false;
        }

        $exists = $user->tenants()
            ->wherePivot('status', 'active')
            ->where('tenants.id', $tenantId)
            ->exists();

        if (! $exists) {
            return false;
        }

        session([self::SESSION_TENANT_ID => $tenantId]);
        session()->forget(self::SESSION_BRANCH_ID);
        $this->clearPermissionCache();
        $this->branch();

        return true;
    }

    public function switchBranch(int $branchId): bool
    {
        if ($this->domainContext->isDomainLocked() && $this->domainContext->domain()?->branch_id) {
            return false;
        }

        $branch = $this->accessibleBranches()->firstWhere('id', $branchId);
        if (! $branch) {
            return false;
        }

        session([self::SESSION_BRANCH_ID => $branch->id]);
        $this->clearPermissionCache();

        return true;
    }

    public function clearPermissionCache(): void
    {
        $this->permissionCache = [];
        $this->ownerCacheKey = null;
        $this->isOwnerCached = false;
        $this->cachedTenant = null;
        $this->cachedTenantUserId = null;
        $this->cachedBranch = null;
        $this->cachedBranchTenantId = null;
        $this->cachedBranches = null;
        $this->cachedBranchesKey = null;
    }

    /**
     * @return Collection<int, Branch>
     */
    public function accessibleBranches(): Collection
    {
        $user = $this->user();
        $tenant = $this->tenant();
        if (! $user || ! $tenant) {
            return collect();
        }

        $roles = UserRole::query()
            ->where('user_id', $user->id)
            ->where('tenant_id', $tenant->id)
            ->get();

        $hasTenantWideAccess = $roles->isEmpty() || $roles->contains(fn (UserRole $ur): bool => $ur->branch_id === null);

        $query = Branch::query()
            ->where('tenant_id', $tenant->id)
            ->where('is_active', true)
            ->orderByDesc('is_default')
            ->orderBy('name');

        if (! $hasTenantWideAccess) {
            $branchIds = $roles->pluck('branch_id')->filter()->unique()->values();
            $query->whereIn('id', $branchIds);
        }

        return $query->get();
    }

    public function activeRoleName(): string
    {
        $user = $this->user();
        $tenant = $this->tenant();
        if (! $user || ! $tenant) {
            return 'Guest';
        }

        $branchId = $this->branchId();

        $userRole = UserRole::query()
            ->with('role')
            ->where('user_id', $user->id)
            ->where('tenant_id', $tenant->id)
            ->whereHas('role', fn ($q) => $q->where('tenant_id', $tenant->id))
            ->where(function ($q) use ($branchId): void {
                $q->whereNull('branch_id');
                if ($branchId) {
                    $q->orWhere('branch_id', $branchId);
                }
            })
            ->first();

        return $userRole?->role?->name ?? 'Staff';
    }

    public function hasPermission(string $permissionName): bool
    {
        return $this->hasAnyPermission([$permissionName]);
    }

    /**
     * @param  array<int, string>  $permissionNames
     */
    public function hasAnyPermission(array $permissionNames): bool
    {
        if (empty($permissionNames)) {
            return true;
        }

        $user = $this->user();
        $tenant = $this->tenant();
        if (! $user || ! $tenant) {
            return false;
        }

        $branchId = $this->branchId();
        $cacheKey = $user->id.':'.$tenant->id.':'.($branchId ?? 'all');

        if (! isset($this->permissionCache[$cacheKey])) {
            $userRoles = UserRole::query()
                ->with(['role.permissions'])
                ->where('user_id', $user->id)
                ->where('tenant_id', $tenant->id)
                ->whereHas('role', fn ($q) => $q->where('tenant_id', $tenant->id))
                ->where(function ($q) use ($branchId): void {
                    $q->whereNull('branch_id');
                    if ($branchId) {
                        $q->orWhere('branch_id', $branchId);
                    }
                })
                ->get();

            $granted = [];
            $isOwner = false;

            foreach ($userRoles as $userRole) {
                if ($userRole->role?->name === 'Owner') {
                    $isOwner = true;
                    break;
                }
                if ($userRole->role) {
                    foreach ($userRole->role->permissions as $perm) {
                        $granted[] = $perm->name;
                    }
                }
            }

            $this->ownerCacheKey = $cacheKey;
            $this->isOwnerCached = $isOwner;
            $this->permissionCache[$cacheKey] = array_values(array_unique($granted));
        }

        if ($this->ownerCacheKey === $cacheKey && $this->isOwnerCached) {
            return true;
        }

        $userPermissions = $this->permissionCache[$cacheKey];
        foreach ($permissionNames as $perm) {
            if (in_array($perm, $userPermissions, true)) {
                return true;
            }
        }

        return false;
    }

    public function tenantSetting(string $key, ?string $default = null): ?string
    {
        return $this->tenant()?->setting($key, $default) ?? $default;
    }

    public function branchSetting(string $key, ?string $default = null): ?string
    {
        return $this->branch()?->setting($key, $default) ?? $default;
    }
}
