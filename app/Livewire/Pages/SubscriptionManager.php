<?php

namespace App\Livewire\Pages;

use App\Models\Plan;
use App\Models\Subscription;
use App\Models\SubscriptionHistory;
use App\Models\SubscriptionPayment;
use App\Services\TenantContextService;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts::app')]
#[Title('Langganan SaaS — Raya POS')]
class SubscriptionManager extends Component
{
    public string $paymentMethod = 'bank_transfer';

    public function switchPlan(int $planId, TenantContextService $ctx): void
    {
        $tenant = $ctx->tenant();
        if (! $tenant) {
            return;
        }

        $plan = Plan::query()->where('is_active', true)->findOrFail($planId);
        $current = $tenant->activeSubscription()->first();

        if (! $current) {
            $this->dispatch('toast', icon: 'error', message: 'Langganan belum tersedia. Hubungi Admin SaaS.');

            return;
        }

        if ($current->payments()->where('status', 'pending')->exists()) {
            $this->dispatch('toast', icon: 'error', message: 'Masih ada pengajuan paket yang menunggu konfirmasi Admin SaaS.');

            return;
        }

        $invoiceNumber = 'INV-REQ-'.now()->format('Ymd').'-'.strtoupper(substr(md5((string) microtime(true)), 0, 5));

        SubscriptionPayment::query()->create([
            'subscription_id' => $current->id,
            'invoice_number' => $invoiceNumber,
            'amount' => $plan->price,
            'payment_method' => $this->paymentMethod,
            'status' => 'pending',
            'paid_at' => null,
        ]);

        $msg = "Pengajuan paket {$plan->name} ({$invoiceNumber}) dibuat. Menunggu konfirmasi pembayaran oleh Admin SaaS.";
        session()->flash('status', $msg);
        $this->dispatch('toast', icon: 'success', message: $msg);
    }

    public function render(TenantContextService $ctx)
    {
        $tenant = $ctx->tenant();
        $subscription = $tenant?->activeSubscription()->with(['plan.features', 'payments', 'histories.oldPlan', 'histories.newPlan'])->first();
        $plans = Plan::query()->with('features')->where('is_active', true)->orderBy('price')->get();

        return view('livewire.pages.subscription-manager', [
            'tenant' => $tenant,
            'subscription' => $subscription,
            'plans' => $plans,
        ]);
    }
}
