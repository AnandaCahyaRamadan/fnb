<?php

namespace App\Services;

use App\Models\Branch;
use App\Models\Domain;
use App\Models\LoyaltyProgram;
use App\Models\Permission;
use App\Models\Plan;
use App\Models\Role;
use App\Models\Subscription;
use App\Models\SubscriptionHistory;
use App\Models\Tenant;
use App\Models\BranchSetting;
use App\Models\TenantUser;
use App\Models\User;
use App\Models\UserRole;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class TenantOnboardingService
{
    public function __construct(
        public AccountingService $accountingService,
    ) {}

    public function registerTenantOwner(
        string $ownerName,
        string $email,
        string $password,
        ?string $phone,
        string $businessName,
        string $branchName,
        string $branchCode,
        ?int $planId = null,
    ): array {
        return DB::transaction(function () use (
            $ownerName,
            $email,
            $password,
            $phone,
            $businessName,
            $branchName,
            $branchCode,
            $planId
        ): array {
            $user = User::query()->create([
                'name' => $ownerName,
                'email' => $email,
                'password' => $password,
                'phone' => $phone,
                'is_active' => true,
            ]);

            $baseSlug = Str::slug($businessName) ?: 'tenant';
            $slug = $baseSlug;
            $suffix = 1;
            while (Tenant::query()->where('slug', $slug)->exists()) {
                $slug = $baseSlug.'-'.$suffix++;
            }

            $tenant = Tenant::query()->create([
                'name' => $businessName,
                'slug' => $slug,
                'status' => 'active',
            ]);

            TenantUser::query()->create([
                'tenant_id' => $tenant->id,
                'user_id' => $user->id,
                'status' => 'active',
                'joined_at' => now(),
            ]);

            $branch = Branch::query()->create([
                'tenant_id' => $tenant->id,
                'name' => $branchName,
                'code' => strtoupper($branchCode),
                'address' => 'Alamat Cabang Utama',
                'is_default' => true,
                'is_active' => true,
            ]);

            $candidateDomain = $slug.'.localhost';
            if (Domain::query()->where('domain', $candidateDomain)->exists()) {
                $candidateDomain = strtolower($branch->code).'.'.$slug.'.localhost';
            }
            if (! Domain::query()->where('domain', $candidateDomain)->exists()) {
                Domain::query()->create([
                    'tenant_id' => $tenant->id,
                    'branch_id' => $branch->id,
                    'domain' => $candidateDomain,
                    'is_primary' => true,
                    'is_active' => true,
                ]);
            }

            BranchSetting::query()->create([
                'branch_id' => $branch->id,
                'key' => 'tax_rate',
                'value' => '11',
            ]);
            BranchSetting::query()->create([
                'branch_id' => $branch->id,
                'key' => 'allow_negative_stock',
                'value' => '0',
            ]);

            $ownerRole = $this->seedDefaultRolesForTenant($tenant);

            UserRole::query()->create([
                'user_id' => $user->id,
                'role_id' => $ownerRole->id,
                'tenant_id' => $tenant->id,
                'branch_id' => null,
            ]);

            $this->accountingService->ensureDefaultAccounts($tenant->id);

            LoyaltyProgram::query()->create([
                'tenant_id' => $tenant->id,
                'name' => 'Member Rewards '.$tenant->name,
                'type' => 'points',
                'target_amount' => 10000,
                'is_active' => true,
            ]);

            $plan = $planId
                ? Plan::query()->find($planId)
                : Plan::query()->where('is_active', true)->orderBy('price')->first();

            if ($plan) {
                $subscription = Subscription::query()->create([
                    'tenant_id' => $tenant->id,
                    'plan_id' => $plan->id,
                    'status' => 'trial',
                    'start_date' => now()->toDateString(),
                    'end_date' => now()->addDays(14)->toDateString(),
                    'trial_ends_at' => now()->addDays(14),
                ]);

                SubscriptionHistory::query()->create([
                    'subscription_id' => $subscription->id,
                    'old_plan_id' => null,
                    'new_plan_id' => $plan->id,
                    'action' => 'trial_started',
                    'created_at' => now(),
                ]);
            }

            return [
                'user' => $user,
                'tenant' => $tenant,
                'branch' => $branch,
            ];
        });
    }

    public function seedDefaultRolesForTenant(Tenant $tenant): Role
    {
        $allPermissions = Permission::all();

        $roleMatrix = [
            'Owner' => $allPermissions->pluck('name')->all(),
            'Manajer Cabang' => ['pos.access', 'catalog.manage', 'inventory.manage', 'purchase.manage', 'customers.manage', 'reports.view'],
            'Kasir' => ['pos.access', 'customers.manage'],
            'Petugas Gudang' => ['inventory.manage', 'purchase.manage'],
            'Finance' => ['accounting.manage', 'reports.view', 'purchase.manage'],
        ];

        $ownerRole = null;

        foreach ($roleMatrix as $roleName => $permNames) {
            $role = Role::query()->firstOrCreate([
                'tenant_id' => $tenant->id,
                'name' => $roleName,
            ]);

            $permIds = $allPermissions->whereIn('name', $permNames)->pluck('id')->all();
            $role->permissions()->sync($permIds);

            if ($roleName === 'Owner') {
                $ownerRole = $role;
            }
        }

        return $ownerRole;
    }
}
