<?php

namespace App\Livewire\Pages;

use App\Models\Branch;
use App\Models\Customer;
use App\Models\LoyaltyProgram;
use App\Models\LoyaltyTransaction;
use App\Models\Product;
use App\Models\Reward;
use App\Models\RewardRedemption;
use App\Services\LoyaltyService;
use App\Services\SubscriptionGuardService;
use App\Services\TenantContextService;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Throwable;

#[Layout('layouts::app')]
#[Title('Pelanggan & Loyalty — Raya POS')]
class CustomerLoyalty extends Component
{
    use \App\Livewire\Concerns\FlashesErrorToast;

    #[Url]
    public string $tab = 'customers';

    public string $custName = '';

    public string $custPhone = '';

    public string $custEmail = '';

    public bool $custIsMember = true;

    // Reward form
    public string $rewardName = '';

    public int|string|null $rewardPoints = 10;

    public ?int $rewardProductId = null;

    public ?string $eventStartsAt = null;

    public ?string $eventEndsAt = null;

    public ?int $selectedProgramId = null;

    public string $newEventName = '';

    public ?string $newEventStartsAt = null;

    public ?string $newEventEndsAt = null;

    public ?int $newEventBranchId = null;

    public ?int $eventBranchId = null;

    // Redeem form
    public ?int $redeemCustomerId = null;

    public ?int $redeemRewardId = null;

    public ?string $errorMessage = null;

    public function mount(TenantContextService $ctx): void
    {
        $program = LoyaltyProgram::query()->where('tenant_id', $ctx->tenantId())->latest('id')->first();
        if ($program) {
            $this->selectedProgramId = $program->id;
            $this->eventBranchId = $program->branch_id;
            $this->eventStartsAt = $program->starts_at?->format('Y-m-d');
            $this->eventEndsAt = $program->ends_at?->format('Y-m-d');
        }
    }

    public function createCustomer(TenantContextService $ctx): void
    {
        $tenantId = $ctx->tenantId();
        if (! $tenantId) {
            return;
        }
        $this->validate([
            'custName' => ['required', 'string', 'max:140'],
            'custPhone' => ['nullable', 'string', 'max:30'],
            'custEmail' => ['nullable', 'email', 'max:140'],
        ]);

        $count = Customer::query()->where('tenant_id', $tenantId)->count() + 1;
        Customer::query()->create([
            'tenant_id' => $tenantId,
            'customer_number' => sprintf('C-%05d', $count),
            'name' => $this->custName,
            'phone' => $this->custPhone ?: null,
            'email' => $this->custEmail ?: null,
            'is_member' => $this->custIsMember,
            'membership_status' => $this->custIsMember ? 'active' : 'non_member',
            'registered_at' => $this->custIsMember ? now() : null,
        ]);

        $this->custName = '';
        $this->custPhone = '';
        $this->custEmail = '';
        session()->flash('status', 'Pelanggan baru berhasil disimpan.');
    }

    public function activateMember(int $customerId, TenantContextService $ctx): void
    {
        $customer = Customer::query()->where('tenant_id', $ctx->tenantId())->findOrFail($customerId);
        $customer->update([
            'is_member' => true,
            'membership_status' => 'active',
            'registered_at' => $customer->registered_at ?? now(),
        ]);
        session()->flash('status', $customer->name.' sekarang menjadi Member Aktif.');
    }

    public function createReward(TenantContextService $ctx, SubscriptionGuardService $subscriptionGuard): void
    {
        if (! $subscriptionGuard->hasFeature($ctx->tenant(), 'loyalty_module', false)) {
            $this->errorMessage = 'Fitur Program Loyalty & Reward memerlukan paket Growth atau Enterprise.';

            return;
        }

        $tenantId = $ctx->tenantId();
        $program = LoyaltyProgram::query()->where('tenant_id', $tenantId)->first();
        if (! $program) {
            $program = LoyaltyProgram::query()->create([
                'tenant_id' => $tenantId,
                'name' => 'Member Rewards',
                'type' => 'points',
                'target_amount' => 10000,
                'is_active' => true,
            ]);
        }
        $this->validate([
            'rewardName' => ['required', 'string', 'max:140'],
            'rewardPoints' => ['required', 'integer', 'min:1'],
            'rewardProductId' => ['nullable', 'exists:products,id'],
        ]);
        Reward::query()->create([
            'program_id' => $program->id,
            'product_id' => $this->rewardProductId ?: null,
            'name' => $this->rewardName,
            'required_amount' => $this->rewardPoints,
            'is_active' => true,
        ]);
        $this->rewardName = '';
        $this->rewardPoints = 10;
        $this->rewardProductId = null;
        session()->flash('status', 'Reward loyalty berhasil ditambahkan.');
    }

    public function toggleProgramActive(TenantContextService $ctx, SubscriptionGuardService $subscriptionGuard): void
    {
        $this->errorMessage = null;
        if (! $subscriptionGuard->hasFeature($ctx->tenant(), 'loyalty_module', false)) {
            $this->errorMessage = 'Fitur Program Loyalty & Reward memerlukan paket Growth atau Enterprise.';

            return;
        }

        $program = $this->selectedProgramId
            ? LoyaltyProgram::query()->where('tenant_id', $ctx->tenantId())->find($this->selectedProgramId)
            : LoyaltyProgram::query()->where('tenant_id', $ctx->tenantId())->latest('id')->first();
        if (! $program) {
            $program = LoyaltyProgram::query()->create([
                'tenant_id' => $ctx->tenantId(),
                'name' => 'Member Rewards',
                'type' => 'points',
                'target_amount' => 10000,
                'is_active' => true,
            ]);
            session()->flash('status', 'Event / Program Loyalty diaktifkan.');

            return;
        }

        $program->update(['is_active' => ! $program->is_active]);
        $msg = $program->is_active ? 'Event / Program Loyalty diaktifkan.' : 'Event / Program Loyalty dimatikan.';
        session()->flash('status', $msg);
        $this->dispatch('toast', icon: 'success', message: $msg);
    }

    public function selectProgram(int $programId, TenantContextService $ctx): void
    {
        $program = LoyaltyProgram::query()->where('tenant_id', $ctx->tenantId())->findOrFail($programId);
        $this->selectedProgramId = $program->id;
        $this->eventStartsAt = $program->starts_at?->format('Y-m-d');
        $this->eventEndsAt = $program->ends_at?->format('Y-m-d');
    }

    public function deleteProgram(int $programId, TenantContextService $ctx): void
    {
        $this->errorMessage = null;
        $tenantId = $ctx->tenantId();
        $program = LoyaltyProgram::query()->where('tenant_id', $tenantId)->findOrFail($programId);

        $name = $program->name;
        DB::transaction(function () use ($program): void {
            $rewardIds = $program->rewards()->pluck('id');
            if ($rewardIds->isNotEmpty()) {
                RewardRedemption::query()->whereIn('reward_id', $rewardIds)->delete();
            }
            $program->rewards()->delete();
            $program->transactions()->delete();
            $program->delete();
        });

        if ($this->selectedProgramId === $programId) {
            $this->selectedProgramId = null;
            $this->eventStartsAt = '';
            $this->eventEndsAt = '';
        }

        $this->dispatch('toast', icon: 'success', message: "Event {$name} berhasil dihapus.");
    }

    public function createEvent(TenantContextService $ctx, SubscriptionGuardService $subscriptionGuard): void
    {
        $this->errorMessage = null;
        if (! $subscriptionGuard->hasFeature($ctx->tenant(), 'loyalty_module', false)) {
            return;
        }

        $runningProgram = LoyaltyProgram::query()
            ->where('tenant_id', $ctx->tenantId())
            ->get()
            ->first(fn (LoyaltyProgram $p): bool => $p->isCurrentlyRunning());

        if ($runningProgram) {
            $msg = "Tidak bisa membuat event baru karena event \"{$runningProgram->name}\" sedang berlangsung. Nonaktifkan event tersebut terlebih dahulu.";
            $this->errorMessage = $msg;
            $this->dispatch('toast', icon: 'error', message: $msg);

            return;
        }

        $this->validate([
            'newEventName' => ['required', 'string', 'max:140'],
            'newEventStartsAt' => ['nullable', 'date'],
            'newEventEndsAt' => ['nullable', 'date', 'after_or_equal:newEventStartsAt'],
        ]);

        $isOwner = strtolower($ctx->activeRoleName()) === 'owner';
        $program = LoyaltyProgram::query()->create([
            'tenant_id' => $ctx->tenantId(),
            'branch_id' => $isOwner ? ($this->newEventBranchId ?: null) : $ctx->branchId(),
            'name' => $this->newEventName,
            'type' => 'points',
            'target_amount' => 10000,
            'starts_at' => $this->newEventStartsAt ?: null,
            'ends_at' => $this->newEventEndsAt ?: null,
            'is_active' => true,
        ]);

        $this->selectedProgramId = $program->id;
        $this->eventBranchId = $program->branch_id;
        $this->eventStartsAt = $program->starts_at?->format('Y-m-d');
        $this->eventEndsAt = $program->ends_at?->format('Y-m-d');
        $this->newEventName = '';
        $this->newEventBranchId = null;
        $this->newEventStartsAt = null;
        $this->newEventEndsAt = null;

        $msg = "Event {$program->name} berhasil dibuat.";
        session()->flash('status', $msg);
        $this->dispatch('toast', icon: 'success', message: $msg);
    }

    public function saveEventPeriod(TenantContextService $ctx, SubscriptionGuardService $subscriptionGuard): void
    {
        if (! $subscriptionGuard->hasFeature($ctx->tenant(), 'loyalty_module', false)) {
            return;
        }

        $this->validate([
            'eventStartsAt' => ['nullable', 'date'],
            'eventEndsAt' => ['nullable', 'date', 'after_or_equal:eventStartsAt'],
        ]);

        $program = LoyaltyProgram::query()->where('tenant_id', $ctx->tenantId())->latest('id')->first();
        if ($program) {
            $program->update([
                'starts_at' => $this->eventStartsAt ?: null,
                'ends_at' => $this->eventEndsAt ?: null,
            ]);
            $msg = 'Periode event loyalty berhasil diperbarui.';
            session()->flash('status', $msg);
            $this->dispatch('toast', icon: 'success', message: $msg);
        }
    }

    public function deleteReward(int $rewardId, TenantContextService $ctx): void
    {
        $reward = Reward::query()
            ->whereHas('program', fn ($q) => $q->where('tenant_id', $ctx->tenantId()))
            ->findOrFail($rewardId);

        DB::transaction(function () use ($reward): void {
            RewardRedemption::query()->where('reward_id', $reward->id)->delete();
            $reward->delete();
        });

        $msg = 'Reward berhasil dihapus.';
        session()->flash('status', $msg);
        $this->dispatch('toast', icon: 'success', message: $msg);
    }

    public function redeem(TenantContextService $ctx, LoyaltyService $loyalty, SubscriptionGuardService $subscriptionGuard): void
    {
        $this->errorMessage = null;
        if (! $subscriptionGuard->hasFeature($ctx->tenant(), 'loyalty_module', false)) {
            $this->errorMessage = 'Penukaran reward hanya tersedia pada paket Growth atau Enterprise.';

            return;
        }

        $this->validate([
            'redeemCustomerId' => ['required', 'exists:customers,id'],
            'redeemRewardId' => ['required', 'exists:rewards,id'],
        ]);

        try {
            $customer = Customer::query()->where('tenant_id', $ctx->tenantId())->findOrFail($this->redeemCustomerId);
            $reward = Reward::query()->whereHas('program', fn ($q) => $q->where('tenant_id', $ctx->tenantId()))->findOrFail($this->redeemRewardId);
            $loyalty->redeemReward(
                $customer,
                $reward,
                null,
                1,
                $ctx->branchId(),
                $ctx->user()?->id
            );
            session()->flash('status', 'Penukaran reward '.$reward->name.' untuk '.$customer->name.' berhasil!');
        } catch (Throwable $e) {
            $this->errorMessage = $e->getMessage();
        }
    }

    public function render(TenantContextService $ctx, SubscriptionGuardService $subscriptionGuard)
    {
        $tenant = $ctx->tenant();
        $tenantId = $tenant?->id;
        $loyaltyEnabled = $subscriptionGuard->hasFeature($tenant, 'loyalty_module', false);
        $isOwner = strtolower($ctx->activeRoleName()) === 'owner';
        $programs = LoyaltyProgram::query()
            ->with(['rewards.product', 'branch'])
            ->where('tenant_id', $tenantId)
            ->when(! $isOwner, fn ($q) => $q->where(fn ($b) => $b->whereNull('branch_id')->orWhere('branch_id', $ctx->branchId())))
            ->latest('id')
            ->get();
        $program = $this->selectedProgramId
            ? ($programs->firstWhere('id', $this->selectedProgramId) ?? $programs->first())
            : $programs->first();
        $activeProgram = $programs->first(fn (LoyaltyProgram $p): bool => $p->isCurrentlyRunning() && $p->appliesToBranch($ctx->branchId()));
        $branches = Branch::query()->where('tenant_id', $tenantId)->where('is_active', true)->orderBy('name')->get(['id', 'name']);

        $customers = Customer::query()
            ->when(
                $activeProgram,
                fn ($q) => $q->withSum(['loyaltyTransactions as points_balance' => fn ($sub) => $sub->where('program_id', $activeProgram->id)], 'amount'),
                fn ($q) => $q->selectRaw('customers.*, 0 as points_balance')
            )
            ->where('tenant_id', $tenantId)
            ->orderByDesc('is_member')
            ->orderBy('name')
            ->get();
        $products = Product::query()->where('tenant_id', $tenantId)->where('is_active', true)->orderBy('name')->get(['id', 'name']);
        $transactions = LoyaltyTransaction::query()
            ->with(['customer', 'order'])
            ->whereHas('customer', fn ($q) => $q->where('tenant_id', $tenantId))
            ->latest('id')
            ->limit(25)
            ->get();
        $redemptions = RewardRedemption::query()
            ->with(['customer', 'reward'])
            ->whereHas('customer', fn ($q) => $q->where('tenant_id', $tenantId))
            ->latest('id')
            ->limit(20)
            ->get();

        return view('livewire.pages.customer-loyalty', [
            'customers' => $customers,
            'program' => $program,
            'programs' => $programs,
            'branches' => $branches,
            'products' => $products,
            'transactions' => $transactions,
            'redemptions' => $redemptions,
            'loyaltyEnabled' => $loyaltyEnabled,
            'isOwner' => strtolower($ctx->activeRoleName()) === 'owner',
        ]);
    }
}
