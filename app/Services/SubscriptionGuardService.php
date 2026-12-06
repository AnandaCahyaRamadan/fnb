<?php

namespace App\Services;

use App\Models\Subscription;
use App\Models\SubscriptionHistory;
use App\Models\Tenant;

class SubscriptionGuardService
{
    /** @var array<int, Subscription|null> */
    private array $subscriptionCache = [];

    /** @var array<int, array{allowed: bool, status: string, days_remaining: int|null, message: string|null, subscription: Subscription|null}> */
    private array $evaluationCache = [];

    public function clearCache(?int $tenantId = null): void
    {
        if ($tenantId === null) {
            $this->subscriptionCache = [];
            $this->evaluationCache = [];
        } else {
            unset($this->subscriptionCache[$tenantId], $this->evaluationCache[$tenantId]);
        }
    }

    private function activeSubscriptionFor(Tenant $tenant): ?Subscription
    {
        if (! array_key_exists($tenant->id, $this->subscriptionCache)) {
            $this->subscriptionCache[$tenant->id] = $tenant->activeSubscription()->with('plan.features')->first();
        }

        return $this->subscriptionCache[$tenant->id];
    }

    /**
     * Evaluate and auto-transition expired trial/active subscriptions for a tenant.
     *
     * @return array{allowed: bool, status: string, days_remaining: int|null, message: string|null, subscription: Subscription|null}
     */
    public function evaluate(?Tenant $tenant): array
    {
        if (! $tenant) {
            return [
                'allowed' => true,
                'status' => 'none',
                'days_remaining' => null,
                'message' => null,
                'subscription' => null,
            ];
        }

        if (isset($this->evaluationCache[$tenant->id])) {
            return $this->evaluationCache[$tenant->id];
        }

        $sub = $this->activeSubscriptionFor($tenant);

        if (! $sub) {
            return [
                'allowed' => false,
                'status' => 'none',
                'days_remaining' => 0,
                'message' => 'Bisnis belum memiliki paket langganan aktif. Silakan pilih paket untuk melanjutkan.',
                'subscription' => null,
            ];
        }

        if ($sub->status === 'trial' && $sub->trial_ends_at !== null && now()->greaterThan($sub->trial_ends_at)) {
            $sub->update(['status' => 'expired']);
            SubscriptionHistory::query()->create([
                'subscription_id' => $sub->id,
                'old_plan_id' => $sub->plan_id,
                'new_plan_id' => $sub->plan_id,
                'action' => 'trial_expired',
                'created_at' => now(),
            ]);
        } elseif ($sub->status === 'active' && $sub->end_date !== null && now()->startOfDay()->greaterThan($sub->end_date->copy()->endOfDay())) {
            $sub->update(['status' => 'expired']);
            SubscriptionHistory::query()->create([
                'subscription_id' => $sub->id,
                'old_plan_id' => $sub->plan_id,
                'new_plan_id' => $sub->plan_id,
                'action' => 'subscription_expired',
                'created_at' => now(),
            ]);
        }

        if (in_array($sub->status, ['expired', 'cancelled'], true)) {
            $msg = $sub->status === 'cancelled'
                ? 'Langganan bisnis ini telah dibatalkan. Silakan aktifkan kembali paket untuk menggunakan POS dan modul operasional.'
                : 'Masa trial atau periode langganan telah berakhir. Silakan pilih dan bayar paket langganan untuk membuka kembali fitur operasional.';

            return [
                'allowed' => false,
                'status' => $sub->status,
                'days_remaining' => 0,
                'message' => $msg,
                'subscription' => $sub,
            ];
        }

        $daysRemaining = null;
        if ($sub->status === 'trial' && $sub->trial_ends_at) {
            $daysRemaining = max(0, (int) ceil(now()->floatDiffInDays($sub->trial_ends_at, false)));
        } elseif ($sub->end_date) {
            $daysRemaining = max(0, (int) ceil(now()->startOfDay()->floatDiffInDays($sub->end_date->copy()->endOfDay(), false)));
        }

        return $this->evaluationCache[$tenant->id] = [
            'allowed' => true,
            'status' => $sub->status,
            'days_remaining' => $daysRemaining,
            'message' => $sub->status === 'past_due'
                ? 'Tagihan langganan jatuh tempo (Past Due). Harap segera lunasi agar layanan tidak terkunci.'
                : null,
            'subscription' => $sub,
        ];
    }

    public function featureValue(?Tenant $tenant, string $key, ?string $default = null): ?string
    {
        if (! $tenant) {
            return $default;
        }

        $sub = $this->activeSubscriptionFor($tenant);

        return $sub?->plan?->featureValue($key, $default) ?? $default;
    }

    public function hasFeature(?Tenant $tenant, string $key, bool $default = false): bool
    {
        $val = $this->featureValue($tenant, $key, $default ? 'true' : 'false');

        return strtolower((string) $val) === 'true';
    }

    public function hasFullAccounting(?Tenant $tenant): bool
    {
        return strtolower((string) $this->featureValue($tenant, 'accounting_module', 'basic')) === 'full';
    }
}
