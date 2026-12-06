<?php

namespace App\Services;

use App\Models\Customer;
use App\Models\LoyaltyProgram;
use App\Models\LoyaltyTransaction;
use App\Models\Order;
use App\Models\Reward;
use App\Models\RewardRedemption;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class LoyaltyService
{
    public function __construct(
        public SubscriptionGuardService $subscriptionGuard,
        public InventoryService $inventoryService,
        public AccountingService $accountingService,
    ) {}

    public function awardPointsForOrder(Order $order): ?LoyaltyTransaction
    {
        if ($order->status !== 'completed' || ! $order->customer_id) {
            return null;
        }

        $order->loadMissing('tenant');
        if (! $this->subscriptionGuard->hasFeature($order->tenant, 'loyalty_module', false)) {
            return null;
        }

        $customer = Customer::query()->find($order->customer_id);
        if (! $customer || ! $customer->is_member || $customer->membership_status !== 'active') {
            return null;
        }

        $existing = LoyaltyTransaction::query()
            ->where('order_id', $order->id)
            ->where('type', 'earn')
            ->first();

        if ($existing) {
            return $existing;
        }

        $program = LoyaltyProgram::query()
            ->where('tenant_id', $order->tenant_id)
            ->where('is_active', true)
            ->latest('id')
            ->get()
            ->first(fn (LoyaltyProgram $p): bool => $p->isCurrentlyRunning() && $p->appliesToBranch($order->branch_id));

        if (! $program) {
            return null;
        }

        $hasEligibleProduct = $order->items()
            ->whereHas('product', fn ($q) => $q->where('earns_loyalty_point', true))
            ->exists();

        if (! $hasEligibleProduct) {
            return null;
        }

        $earned = 1;

        return LoyaltyTransaction::query()->create([
            'customer_id' => $customer->id,
            'program_id' => $program->id,
            'order_id' => $order->id,
            'type' => 'earn',
            'amount' => $earned,
            'description' => 'Poin dari order '.$order->order_number,
            'created_at' => now(),
        ]);
    }

    public function redeemReward(
        Customer $customer,
        Reward $reward,
        ?Order $order = null,
        int $quantity = 1,
        ?int $branchId = null,
        ?int $userId = null
    ): RewardRedemption {
        $customer->loadMissing('tenant');
        if (! $this->subscriptionGuard->hasFeature($customer->tenant, 'loyalty_module', false)) {
            throw new InvalidArgumentException('Fitur Program Loyalty & Reward hanya tersedia pada paket Growth atau Enterprise.');
        }

        if (! $customer->is_member || $customer->membership_status !== 'active') {
            throw new InvalidArgumentException('Pelanggan harus berstatus member aktif untuk menukar reward.');
        }

        if (! $reward->is_active || ! $reward->program?->isCurrentlyRunning()) {
            throw new InvalidArgumentException('Reward tidak aktif atau periode event loyalty sudah berakhir.');
        }

        $neededPoints = $reward->required_amount * $quantity;
        if ($customer->pointsBalance() < $neededPoints) {
            throw new InvalidArgumentException('Saldo poin member tidak mencukupi.');
        }

        return DB::transaction(function () use ($customer, $reward, $order, $quantity, $neededPoints, $branchId, $userId): RewardRedemption {
            LoyaltyTransaction::query()->create([
                'customer_id' => $customer->id,
                'program_id' => $reward->program_id,
                'order_id' => $order?->id,
                'type' => 'redeem',
                'amount' => -$neededPoints,
                'description' => 'Penukaran reward: '.$reward->name.' (x'.$quantity.')',
                'created_at' => now(),
            ]);

            $redemption = RewardRedemption::query()->create([
                'reward_id' => $reward->id,
                'customer_id' => $customer->id,
                'order_id' => $order?->id,
                'quantity' => $quantity,
                'created_at' => now(),
            ]);

            $effectiveBranchId = $branchId ?? $order?->branch_id;
            if ($reward->product_id && $effectiveBranchId) {
                $totalCogs = $this->inventoryService->deductRecipeForProduct(
                    $customer->tenant,
                    (int) $effectiveBranchId,
                    (int) $reward->product_id,
                    $reward->variant_id ? (int) $reward->variant_id : null,
                    $quantity,
                    RewardRedemption::class,
                    (int) $redemption->id
                );

                if ($totalCogs > 0) {
                    $cogsAccount = $this->accountingService->accountByCode((int) $customer->tenant_id, '5001');
                    $inventoryAccount = $this->accountingService->accountByCode((int) $customer->tenant_id, '1101');

                    $this->accountingService->postJournal(
                        tenantId: (int) $customer->tenant_id,
                        branchId: (int) $effectiveBranchId,
                        createdBy: $userId,
                        transactionType: 'cogs',
                        transactionDate: now()->toDateString(),
                        description: "HPP Penukaran Reward: {$reward->name} (x{$quantity})",
                        lines: [
                            ['account_id' => $cogsAccount->id, 'debit' => $totalCogs, 'credit' => 0],
                            ['account_id' => $inventoryAccount->id, 'debit' => 0, 'credit' => $totalCogs],
                        ],
                        sourceType: RewardRedemption::class,
                        sourceId: (int) $redemption->id,
                        idempotencyKey: "reward-redeem-{$redemption->id}"
                    );
                }
            }

            return $redemption;
        });
    }
}
