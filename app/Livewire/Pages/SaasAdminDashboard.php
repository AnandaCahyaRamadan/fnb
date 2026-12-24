<?php

namespace App\Livewire\Pages;

use App\Models\Branch;
use App\Models\Domain;
use App\Models\Order;
use App\Models\Permission;
use App\Models\Plan;
use App\Models\PlanFeature;
use App\Models\Subscription;
use App\Models\SubscriptionHistory;
use App\Models\SubscriptionPayment;
use App\Models\Tenant;
use App\Models\User;
use App\Services\SubscriptionGuardService;
use App\Services\TenantOnboardingService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;

#[Layout('layouts::app')]
#[Title('Manajemen Internal SaaS — Raya POS Platform')]
class SaasAdminDashboard extends Component
{
    use \App\Livewire\Concerns\FlashesErrorToast;

    #[Url]
    public string $section = 'overview';

    public string $tenantSearch = '';

    public string $statusFilter = '';

    public string $userSearch = '';

    public string $invoiceFilter = '';

    // Inspect Tenant Modal
    public ?int $inspectTenantId = null;

    // Assign / Edit Tenant Subscription Modal
    public ?int $editingTenantId = null;

    public ?int $assignPlanId = null;

    public string $assignSubStatus = 'active';

    public int|string|null $extendDays = 14;

    // Onboard New Tenant from Internal SaaS
    public bool $showCreateTenantModal = false;

    public string $newOwnerName = '';

    public string $newOwnerEmail = '';

    public string $newOwnerPhone = '';

    public string $newOwnerPassword = 'password';

    public string $newBusinessName = '';

    public string $newBranchName = 'Cabang Utama';

    public string $newBranchCode = 'CAB01';

    public ?int $newTenantPlanId = null;

    // Create / Edit Plan
    public string $planName = '';

    public float|string|null $planPrice = 0;

    public string $planBillingCycle = 'monthly';

    public ?int $editingPlanId = null;

    public string $editPlanName = '';

    public float|string|null $editPlanPrice = 0;

    public string $editPlanBillingCycle = 'monthly';

    /** @var array<int, string> */
    public array $editPlanFeatures = [];

    // Plan feature form
    public ?int $featurePlanId = null;

    public string $featureKey = '';

    public string $featureValue = '';

    // Domain creation
    public ?int $domBranchId = null;

    public string $domHostname = '';

    // Manual Invoice creation
    public ?int $invoiceTenantId = null;

    public float|string|null $invoiceAmount = 0;

    public string $invoiceMethod = 'bank_transfer';

    public string $invoiceStatus = 'pending';

    // Create Platform Admin User
    public string $adminName = '';

    public string $adminEmail = '';

    // Edit User Modal
    public ?int $editingUserId = null;

    public string $editUserName = '';

    public string $editUserEmail = '';

    public string $editUserPassword = '';

    public string $adminPassword = 'password';

    public ?string $errorMessage = null;

    public function syncAllSubscriptions(SubscriptionGuardService $guard): void
    {
        $expiredCount = 0;
        foreach (Tenant::query()->get() as $tenant) {
            $before = $tenant->activeSubscription()->value('status');
            $after = $guard->evaluate($tenant);
            if ($before !== $after['status'] && $after['status'] === 'expired') {
                $expiredCount++;
            }
        }

        session()->flash('status', "Sinkronisasi selesai. {$expiredCount} langganan diperbarui menjadi expired.");
    }

    public function inspectTenant(int $tenantId): void
    {
        $this->inspectTenantId = $tenantId;
    }

    public function createTenantFromAdmin(TenantOnboardingService $onboarding): void
    {
        $this->errorMessage = null;
        $validated = $this->validate([
            'newOwnerName' => ['required', 'string', 'max:140'],
            'newOwnerEmail' => ['required', 'email', 'max:140', 'unique:users,email'],
            'newOwnerPhone' => ['nullable', 'string', 'max:30'],
            'newOwnerPassword' => ['required', 'string', 'min:6'],
            'newBusinessName' => ['required', 'string', 'max:160'],
            'newBranchName' => ['required', 'string', 'max:140'],
            'newBranchCode' => ['required', 'string', 'max:20'],
            'newTenantPlanId' => ['nullable', 'exists:plans,id'],
        ]);

        $res = $onboarding->registerTenantOwner(
            ownerName: $validated['newOwnerName'],
            email: $validated['newOwnerEmail'],
            password: $validated['newOwnerPassword'],
            phone: $validated['newOwnerPhone'] ?: null,
            businessName: $validated['newBusinessName'],
            branchName: $validated['newBranchName'],
            branchCode: $validated['newBranchCode'],
            planId: $validated['newTenantPlanId'],
        );

        $this->showCreateTenantModal = false;
        $this->newOwnerName = '';
        $this->newOwnerEmail = '';
        $this->newOwnerPhone = '';
        $this->newBusinessName = '';
        session()->flash('status', "Tenant {$res['tenant']->name} beserta cabang & domain berhasil dibuat.");
    }

    public function toggleTenantStatus(int $tenantId): void
    {
        $tenant = Tenant::query()->findOrFail($tenantId);
        $newStatus = $tenant->status === 'active' ? 'suspended' : 'active';
        $tenant->update(['status' => $newStatus]);

        session()->flash('status', "Status tenant {$tenant->name} diubah menjadi {$newStatus}.");
    }

    public function deleteTenant(int $tenantId): void
    {
        $tenant = Tenant::query()->findOrFail($tenantId);
        $name = $tenant->name;

        DB::transaction(function () use ($tenant, $tenantId): void {
            Schema::disableForeignKeyConstraints();
            try {
                $userIds = DB::table('tenant_users')->where('tenant_id', $tenantId)->pluck('user_id');
                $branchIds = DB::table('branches')->where('tenant_id', $tenantId)->pluck('id');
                $productIds = DB::table('products')->where('tenant_id', $tenantId)->pluck('id');
                $ingredientIds = DB::table('ingredients')->where('tenant_id', $tenantId)->pluck('id');
                $orderIds = DB::table('orders')->where('tenant_id', $tenantId)->pluck('id');
                $poIds = DB::table('purchase_orders')->where('tenant_id', $tenantId)->pluck('id');
                $txIds = DB::table('financial_transactions')->where('tenant_id', $tenantId)->pluck('id');
                $roleIds = DB::table('roles')->where('tenant_id', $tenantId)->pluck('id');

                if ($orderIds->isNotEmpty()) {
                    $orderItemIds = DB::table('order_items')->whereIn('order_id', $orderIds)->pluck('id');
                    if ($orderItemIds->isNotEmpty()) {
                        DB::table('order_item_addons')->whereIn('order_item_id', $orderItemIds)->delete();
                    }
                    DB::table('order_items')->whereIn('order_id', $orderIds)->delete();
                    DB::table('payments')->whereIn('order_id', $orderIds)->delete();
                    DB::table('orders')->whereIn('id', $orderIds)->delete();
                }

                if ($poIds->isNotEmpty()) {
                    DB::table('purchase_order_items')->whereIn('purchase_order_id', $poIds)->delete();
                    DB::table('purchase_orders')->whereIn('id', $poIds)->delete();
                }

                if ($txIds->isNotEmpty()) {
                    DB::table('financial_transaction_items')->whereIn('financial_transaction_id', $txIds)->delete();
                    DB::table('financial_transactions')->whereIn('id', $txIds)->delete();
                }

                if ($ingredientIds->isNotEmpty()) {
                    if (Schema::hasTable('ingredient_costs')) {
                        DB::table('ingredient_costs')->whereIn('ingredient_id', $ingredientIds)->delete();
                    }
                    DB::table('product_recipes')->whereIn('ingredient_id', $ingredientIds)->delete();
                    DB::table('ingredients')->whereIn('id', $ingredientIds)->delete();
                }

                if ($productIds->isNotEmpty()) {
                    DB::table('product_variants')->whereIn('product_id', $productIds)->delete();
                    DB::table('product_addons')->whereIn('product_id', $productIds)->delete();
                    DB::table('product_recipes')->whereIn('product_id', $productIds)->delete();
                    DB::table('products')->whereIn('id', $productIds)->delete();
                }

                if ($branchIds->isNotEmpty()) {
                    DB::table('branch_settings')->whereIn('branch_id', $branchIds)->delete();
                    DB::table('stocks')->whereIn('branch_id', $branchIds)->delete();
                    DB::table('stock_movements')->whereIn('branch_id', $branchIds)->delete();
                    DB::table('branches')->whereIn('id', $branchIds)->delete();
                }

                if ($roleIds->isNotEmpty()) {
                    DB::table('role_permissions')->whereIn('role_id', $roleIds)->delete();
                    DB::table('roles')->whereIn('id', $roleIds)->delete();
                }

                $customerIds = DB::table('customers')->where('tenant_id', $tenantId)->pluck('id');
                if ($customerIds->isNotEmpty() && Schema::hasTable('loyalty_transactions')) {
                    DB::table('loyalty_transactions')->whereIn('customer_id', $customerIds)->delete();
                }

                if ($branchIds->isNotEmpty()) {
                    $adjIds = DB::table('stock_adjustments')->whereIn('branch_id', $branchIds)->pluck('id');
                    if ($adjIds->isNotEmpty()) {
                        DB::table('stock_adjustment_items')->whereIn('adjustment_id', $adjIds)->delete();
                        DB::table('stock_adjustments')->whereIn('id', $adjIds)->delete();
                    }

                    $transferIds = DB::table('stock_transfers')
                        ->whereIn('from_branch_id', $branchIds)
                        ->orWhereIn('to_branch_id', $branchIds)
                        ->pluck('id');
                    if ($transferIds->isNotEmpty()) {
                        DB::table('stock_transfer_items')->whereIn('stock_transfer_id', $transferIds)->delete();
                        DB::table('stock_transfers')->whereIn('id', $transferIds)->delete();
                    }
                }

                $tenantTables = [
                    'categories', 'domains', 'suppliers', 'customers',
                    'loyalty_programs', 'loyalty_rewards', 'accounts',
                    'dining_tables', 'shift_schedules', 'shifts',
                    'attendances', 'payrolls', 'subscriptions',
                    'subscription_invoices', 'user_roles', 'tenant_users',
                ];
                foreach ($tenantTables as $tbl) {
                    if (Schema::hasTable($tbl) && Schema::hasColumn($tbl, 'tenant_id')) {
                        DB::table($tbl)->where('tenant_id', $tenantId)->delete();
                    }
                }

                $tenant->delete();

                if ($userIds->isNotEmpty()) {
                    $otherTenantUserIds = DB::table('tenant_users')->whereIn('user_id', $userIds)->pluck('user_id');
                    User::query()
                        ->whereIn('id', $userIds)
                        ->whereNotIn('id', $otherTenantUserIds)
                        ->where('is_platform_admin', false)
                        ->delete();
                }
            } finally {
                Schema::enableForeignKeyConstraints();
            }
        });

        $this->dispatch('toast', icon: 'success', message: "Tenant {$name} berhasil dihapus.");
    }

    public function openAssignModal(int $tenantId): void
    {
        $tenant = Tenant::query()->with('activeSubscription')->findOrFail($tenantId);
        $this->editingTenantId = $tenant->id;
        $this->assignPlanId = $tenant->activeSubscription?->plan_id ?? Plan::query()->orderBy('price')->value('id');
        $this->assignSubStatus = $tenant->activeSubscription?->status ?? 'active';
        $this->extendDays = 30;
    }

    public function saveTenantSubscription(): void
    {
        if (! $this->editingTenantId || ! $this->assignPlanId) {
            return;
        }

        $tenant = Tenant::query()->findOrFail($this->editingTenantId);
        $plan = Plan::query()->findOrFail($this->assignPlanId);
        $days = max(1, (int) ($this->extendDays ?: 30));

        DB::transaction(function () use ($tenant, $plan, $days): void {
            $sub = $tenant->activeSubscription()->first();
            $oldPlanId = $sub?->plan_id;

            $endDate = now()->addDays($days)->toDateString();
            $trialEndsAt = $this->assignSubStatus === 'trial' ? now()->addDays($days) : $sub?->trial_ends_at;

            if ($sub) {
                $sub->update([
                    'plan_id' => $plan->id,
                    'status' => $this->assignSubStatus,
                    'end_date' => in_array($this->assignSubStatus, ['active', 'trial'], true) ? $endDate : $sub->end_date,
                    'trial_ends_at' => $trialEndsAt,
                ]);
            } else {
                $sub = Subscription::query()->create([
                    'tenant_id' => $tenant->id,
                    'plan_id' => $plan->id,
                    'status' => $this->assignSubStatus,
                    'start_date' => now()->toDateString(),
                    'end_date' => $endDate,
                    'trial_ends_at' => $this->assignSubStatus === 'trial' ? now()->addDays($days) : null,
                ]);
            }

            SubscriptionHistory::query()->create([
                'subscription_id' => $sub->id,
                'old_plan_id' => $oldPlanId,
                'new_plan_id' => $plan->id,
                'action' => 'admin_updated_'.$this->assignSubStatus,
                'created_at' => now(),
            ]);
        });

        $this->editingTenantId = null;
        session()->flash('status', "Langganan tenant {$tenant->name} berhasil diperbarui.");
    }

    public function createPlan(): void
    {
        $this->validate([
            'planName' => ['required', 'string', 'max:100'],
            'planPrice' => ['required', 'numeric', 'min:0'],
            'planBillingCycle' => ['required', 'in:monthly,yearly'],
        ]);

        $plan = Plan::query()->create([
            'name' => $this->planName,
            'price' => (float) ($this->planPrice ?: 0),
            'billing_cycle' => $this->planBillingCycle,
            'is_active' => true,
        ]);

        $this->featurePlanId = $plan->id;
        $this->planName = '';
        $this->planPrice = 0;
        session()->flash('status', "Paket SaaS {$plan->name} berhasil ditambahkan.");
    }

    public function startEditPlan(int $planId): void
    {
        $plan = Plan::query()->with('features')->findOrFail($planId);
        $this->editingPlanId = $plan->id;
        $this->editPlanName = $plan->name;
        $this->editPlanPrice = (float) $plan->price;
        $this->editPlanBillingCycle = $plan->billing_cycle;
        $this->editPlanFeatures = $plan->features->pluck('feature_value', 'id')->map(fn ($v) => (string) $v)->all();
    }

    public function saveEditPlan(): void
    {
        if (! $this->editingPlanId) {
            return;
        }
        $this->validate([
            'editPlanName' => ['required', 'string', 'max:100'],
            'editPlanPrice' => ['required', 'numeric', 'min:0'],
            'editPlanBillingCycle' => ['required', 'in:monthly,yearly'],
        ]);

        $plan = Plan::query()->findOrFail($this->editingPlanId);
        DB::transaction(function () use ($plan): void {
            $plan->update([
                'name' => $this->editPlanName,
                'price' => (float) ($this->editPlanPrice ?: 0),
                'billing_cycle' => $this->editPlanBillingCycle,
            ]);

            foreach ($this->editPlanFeatures as $featureId => $featureValue) {
                PlanFeature::query()
                    ->where('plan_id', $plan->id)
                    ->where('id', (int) $featureId)
                    ->update(['feature_value' => trim((string) $featureValue)]);
            }
        });

        $this->editingPlanId = null;
        $this->editPlanFeatures = [];
        session()->flash('status', "Paket {$plan->name} berhasil diperbarui.");
        $this->dispatch('toast', icon: 'success', message: "Paket {$plan->name} berhasil diperbarui.");
    }

    public function togglePlanActive(int $planId): void
    {
        $plan = Plan::query()->findOrFail($planId);
        $plan->update(['is_active' => ! $plan->is_active]);
    }

    public function deletePlan(int $planId): void
    {
        $plan = Plan::query()->findOrFail($planId);

        if ($plan->subscriptions()->exists()) {
            $this->dispatch('toast', icon: 'error', message: "Paket {$plan->name} tidak bisa dihapus karena masih digunakan oleh tenant.");

            return;
        }

        $planName = $plan->name;
        DB::transaction(function () use ($plan): void {
            $plan->features()->delete();
            $plan->delete();
        });

        if ($this->editingPlanId === $planId) {
            $this->editingPlanId = null;
        }
        if ($this->featurePlanId === $planId) {
            $this->featurePlanId = null;
        }

        $this->dispatch('toast', icon: 'success', message: "Paket {$planName} berhasil dihapus.");
    }

    public function savePlanFeature(): void
    {
        $this->validate([
            'featurePlanId' => ['required', 'exists:plans,id'],
            'featureKey' => ['required', 'string', 'max:80'],
            'featureValue' => ['required', 'string', 'max:120'],
        ]);

        PlanFeature::query()->updateOrCreate(
            ['plan_id' => $this->featurePlanId, 'feature_key' => $this->featureKey],
            ['feature_value' => $this->featureValue]
        );

        $this->featureKey = '';
        $this->featureValue = '';
        session()->flash('status', 'Fitur paket berhasil disimpan.');
    }

    public function deletePlanFeature(int $featureId): void
    {
        PlanFeature::query()->findOrFail($featureId)->delete();
        session()->flash('status', 'Fitur paket dihapus.');
    }

    public function createManualInvoice(): void
    {
        $this->errorMessage = null;
        $this->validate([
            'invoiceTenantId' => ['required', 'exists:tenants,id'],
            'invoiceAmount' => ['required', 'numeric', 'gt:0'],
            'invoiceMethod' => ['required', 'in:bank_transfer,qris,cash,credit_card'],
            'invoiceStatus' => ['required', 'in:pending,paid'],
        ]);

        $tenant = Tenant::query()->with('activeSubscription')->findOrFail($this->invoiceTenantId);
        $sub = $tenant->activeSubscription;
        if (! $sub) {
            $this->errorMessage = "Tenant {$tenant->name} belum memiliki subscription.";

            return;
        }

        $inv = SubscriptionPayment::query()->create([
            'subscription_id' => $sub->id,
            'invoice_number' => 'INV-ADM-'.now()->format('Ymd').'-'.strtoupper(substr(md5((string) microtime(true)), 0, 5)),
            'amount' => (float) $this->invoiceAmount,
            'payment_method' => $this->invoiceMethod,
            'status' => $this->invoiceStatus,
            'paid_at' => $this->invoiceStatus === 'paid' ? now() : null,
        ]);

        $this->invoiceAmount = 0;
        session()->flash('status', "Invoice {$inv->invoice_number} untuk {$tenant->name} berhasil dibuat.");
    }

    public function markInvoicePaid(int $paymentId, SubscriptionGuardService $guard): void
    {
        $payment = SubscriptionPayment::query()->with('subscription')->findOrFail($paymentId);
        $payment->update([
            'status' => 'paid',
            'paid_at' => $payment->paid_at ?? now(),
        ]);

        $sub = $payment->subscription;
        if ($sub) {
            if (str_starts_with($payment->invoice_number, 'INV-REQ-')) {
                $targetPlan = Plan::query()->where('price', $payment->amount)->first();
                $oldPlanId = $sub->plan_id;
                if ($targetPlan) {
                    $sub->update([
                        'plan_id' => $targetPlan->id,
                        'status' => 'active',
                        'start_date' => now()->toDateString(),
                        'end_date' => now()->addMonth()->toDateString(),
                    ]);
                    SubscriptionHistory::query()->create([
                        'subscription_id' => $sub->id,
                        'old_plan_id' => $oldPlanId,
                        'new_plan_id' => $targetPlan->id,
                        'action' => $oldPlanId === $targetPlan->id ? 'renewed' : 'plan_changed',
                        'created_at' => now(),
                    ]);
                }
            } elseif (in_array($sub->status, ['past_due', 'trial', 'expired'], true)) {
                $sub->update([
                    'status' => 'active',
                    'end_date' => now()->addMonth()->toDateString(),
                ]);
            }

            $guard->clearCache($sub->tenant_id);
        }

        $msg = "Invoice {$payment->invoice_number} ditandai lunas.";
        session()->flash('status', $msg);
        $this->dispatch('toast', icon: 'success', message: $msg);
    }

    public function markInvoiceFailed(int $paymentId): void
    {
        $payment = SubscriptionPayment::query()->findOrFail($paymentId);
        $payment->update(['status' => 'failed']);
        session()->flash('status', "Invoice {$payment->invoice_number} ditandai gagal/batal.");
    }

    public function createDomain(): void
    {
        $this->validate([
            'domBranchId' => ['required', 'exists:branches,id'],
            'domHostname' => ['required', 'string', 'max:180', 'unique:domains,domain'],
        ]);

        $branch = Branch::query()->findOrFail($this->domBranchId);
        if (Domain::query()->where('branch_id', $branch->id)->exists()) {
            $this->addError('domBranchId', 'Cabang ini sudah memiliki domain. Satu cabang hanya dapat memiliki 1 domain.');

            return;
        }

        Domain::query()->create([
            'tenant_id' => $branch->tenant_id,
            'branch_id' => $branch->id,
            'domain' => strtolower(trim($this->domHostname)),
            'is_primary' => false,
            'is_active' => true,
        ]);

        $this->domHostname = '';
        session()->flash('status', 'Domain cabang berhasil didaftarkan.');
    }

    public function updateTenantPlanDirect(int $tenantId, int $planId, SubscriptionGuardService $guard): void
    {
        $tenant = Tenant::query()->findOrFail($tenantId);
        $plan = Plan::query()->findOrFail($planId);
        $sub = $tenant->activeSubscription()->first();

        $oldPlanId = $sub?->plan_id;
        if ($sub) {
            $sub->update([
                'plan_id' => $plan->id,
                'status' => 'active',
                'start_date' => now()->toDateString(),
                'end_date' => $plan->billing_cycle === 'yearly' ? now()->addYear()->toDateString() : now()->addMonth()->toDateString(),
            ]);
        } else {
            $sub = Subscription::query()->create([
                'tenant_id' => $tenant->id,
                'plan_id' => $plan->id,
                'status' => 'active',
                'start_date' => now()->toDateString(),
                'end_date' => now()->addMonth()->toDateString(),
            ]);
        }

        SubscriptionHistory::query()->create([
            'subscription_id' => $sub->id,
            'old_plan_id' => $oldPlanId,
            'new_plan_id' => $plan->id,
            'action' => $oldPlanId ? 'plan_changed' : 'subscribed',
            'created_at' => now(),
        ]);

        $guard->clearCache($tenant->id);
        $msg = "Paket {$tenant->name} diubah ke {$plan->name}.";
        session()->flash('status', $msg);
        $this->dispatch('toast', icon: 'success', message: $msg);
    }

    public function toggleDomain(int $domainId): void
    {
        $dom = Domain::query()->findOrFail($domainId);
        $dom->update(['is_active' => ! $dom->is_active]);
    }

    public function deleteDomain(int $domainId): void
    {
        Domain::query()->findOrFail($domainId)->delete();
        session()->flash('status', 'Domain berhasil dihapus.');
    }

    public function createPlatformAdmin(): void
    {
        $this->validate([
            'adminName' => ['required', 'string', 'max:140'],
            'adminEmail' => ['required', 'email', 'max:140', 'unique:users,email'],
            'adminPassword' => ['required', 'string', 'min:6'],
        ]);

        User::query()->create([
            'name' => $this->adminName,
            'email' => $this->adminEmail,
            'password' => $this->adminPassword,
            'is_active' => true,
            'is_platform_admin' => true,
        ]);

        $this->adminName = '';
        $this->adminEmail = '';
        session()->flash('status', 'Akun Platform Super Admin baru berhasil dibuat.');
    }

    public function toggleUserActive(int $userId): void
    {
        if ($userId === auth()->id()) {
            $this->errorMessage = 'Anda tidak dapat menonaktifkan akun sendiri.';

            return;
        }
        $user = User::query()->findOrFail($userId);
        $user->update(['is_active' => ! $user->is_active]);
    }

    public function toggleUserPlatformAdmin(int $userId): void
    {
        if ($userId === auth()->id()) {
            $this->errorMessage = 'Anda tidak dapat mencabut status Super Admin akun sendiri.';

            return;
        }
        $user = User::query()->findOrFail($userId);
        $user->update(['is_platform_admin' => ! $user->is_platform_admin]);
    }

    public function startEditUser(int $userId): void
    {
        $user = User::query()->findOrFail($userId);
        $this->editingUserId = $user->id;
        $this->editUserName = $user->name;
        $this->editUserEmail = $user->email;
        $this->editUserPassword = '';
    }

    public function cancelEditUser(): void
    {
        $this->reset(['editingUserId', 'editUserName', 'editUserEmail', 'editUserPassword']);
    }

    public function saveEditUser(): void
    {
        if (! $this->editingUserId) {
            return;
        }

        $this->validate([
            'editUserName' => ['required', 'string', 'max:140'],
            'editUserEmail' => ['required', 'email', 'max:140', 'unique:users,email,'.$this->editingUserId],
            'editUserPassword' => ['nullable', 'string', 'min:6'],
        ]);

        $user = User::query()->findOrFail($this->editingUserId);
        $updates = [
            'name' => trim($this->editUserName),
            'email' => trim($this->editUserEmail),
        ];
        if (trim($this->editUserPassword) !== '') {
            $updates['password'] = $this->editUserPassword;
        }
        $user->update($updates);

        $this->cancelEditUser();
        $this->dispatch('toast', icon: 'success', message: "Data pengguna {$user->name} berhasil diperbarui.");
    }

    public function deleteUser(int $userId): void
    {
        if ($userId === auth()->id()) {
            $this->dispatch('toast', icon: 'error', message: 'Anda tidak dapat menghapus akun sendiri.');

            return;
        }

        $user = User::query()->findOrFail($userId);
        $name = $user->name;
        DB::transaction(function () use ($user): void {
            Schema::disableForeignKeyConstraints();
            try {
                $user->delete();
            } finally {
                Schema::enableForeignKeyConstraints();
            }
        });
        $this->dispatch('toast', icon: 'success', message: "Pengguna {$name} berhasil dihapus.");
    }

    public function render()
    {
        $tenants = Tenant::query()
            ->withCount(['branches', 'users', 'orders', 'domains'])
            ->with(['activeSubscription.plan.features'])
            ->withSum(['orders as gmv_total' => fn ($q) => $q->where('status', 'completed')], 'total')
            ->when($this->tenantSearch !== '', fn ($q) => $q->where(function ($sub): void {
                $sub->where('name', 'like', '%'.$this->tenantSearch.'%')
                    ->orWhere('slug', 'like', '%'.$this->tenantSearch.'%');
            }))
            ->when($this->statusFilter !== '', fn ($q) => $q->where('status', $this->statusFilter))
            ->orderBy('id')
            ->get();

        $allTenants = Tenant::query()->with(['activeSubscription.plan'])->orderBy('name')->get();
        $plans = Plan::query()->with('features')->withCount('subscriptions')->orderBy('price')->get();

        $payments = SubscriptionPayment::query()
            ->with(['subscription.tenant', 'subscription.plan'])
            ->when($this->invoiceFilter !== '', fn ($q) => $q->where('status', $this->invoiceFilter))
            ->latest('id')
            ->limit(60)
            ->get();

        $subHistories = SubscriptionHistory::query()
            ->with(['subscription.tenant', 'oldPlan', 'newPlan'])
            ->latest('id')
            ->limit(25)
            ->get();

        $users = User::query()
            ->with(['tenants'])
            ->when($this->userSearch !== '', fn ($q) => $q->where(function ($sub): void {
                $sub->where('name', 'like', '%'.$this->userSearch.'%')
                    ->orWhere('email', 'like', '%'.$this->userSearch.'%');
            }))
            ->orderByDesc('is_platform_admin')
            ->orderBy('id')
            ->get();

        $totalSaasRevenue = (float) SubscriptionPayment::query()->where('status', 'paid')->sum('amount');
        $pendingInvoiceTotal = (float) SubscriptionPayment::query()->where('status', 'pending')->sum('amount');
        $activeSubsCount = Subscription::query()->where('status', 'active')->count();
        $trialSubsCount = Subscription::query()->where('status', 'trial')->count();
        $expiredSubsCount = Subscription::query()->whereIn('status', ['expired', 'past_due', 'cancelled'])->count();
        $mrr = (float) Subscription::query()
            ->where('status', 'active')
            ->with('plan')
            ->get()
            ->sum(fn (Subscription $s): float => $s->plan ? ($s->plan->billing_cycle === 'yearly' ? (float) $s->plan->price / 12 : (float) $s->plan->price) : 0);

        $expiringTrials = Subscription::query()
            ->with(['tenant', 'plan'])
            ->where('status', 'trial')
            ->whereNotNull('trial_ends_at')
            ->orderBy('trial_ends_at')
            ->limit(10)
            ->get();

        $totalBranches = Branch::query()->count();
        $totalGmv = (float) Order::query()->where('status', 'completed')->sum('total');
        $totalOrders = Order::query()->where('status', 'completed')->count();

        $editingTenant = $this->editingTenantId ? Tenant::query()->find($this->editingTenantId) : null;
        $inspectedTenant = $this->inspectTenantId
            ? Tenant::query()->with(['branches.domains', 'users', 'activeSubscription.plan.features', 'subscriptions.histories.oldPlan', 'subscriptions.histories.newPlan'])->withCount(['orders', 'products', 'customers'])->find($this->inspectTenantId)
            : null;

        return view('livewire.pages.saas-admin-dashboard', [
            'tenants' => $tenants,
            'allTenants' => $allTenants,
            'plans' => $plans,
            'payments' => $payments,
            'subHistories' => $subHistories,
            'users' => $users,
            'permissions' => Permission::query()->orderBy('scope')->orderBy('name')->get(),
            'domains' => Domain::query()->with(['tenant', 'branch'])->orderBy('tenant_id')->orderBy('id')->get(),
            'allBranches' => Branch::query()->with('tenant')->orderBy('tenant_id')->orderBy('name')->get(),
            'totalTenants' => Tenant::query()->count(),
            'activeTenants' => Tenant::query()->where('status', 'active')->count(),
            'totalUsers' => User::query()->count(),
            'platformAdminCount' => User::query()->where('is_platform_admin', true)->count(),
            'totalBranches' => $totalBranches,
            'activeSubsCount' => $activeSubsCount,
            'trialSubsCount' => $trialSubsCount,
            'expiredSubsCount' => $expiredSubsCount,
            'totalSaasRevenue' => $totalSaasRevenue,
            'pendingInvoiceTotal' => $pendingInvoiceTotal,
            'mrr' => $mrr,
            'expiringTrials' => $expiringTrials,
            'totalGmv' => $totalGmv,
            'totalOrders' => $totalOrders,
            'editingTenant' => $editingTenant,
            'inspectedTenant' => $inspectedTenant,
        ]);
    }
}
