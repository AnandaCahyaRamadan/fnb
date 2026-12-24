<?php

namespace App\Livewire\Pages;

use App\Models\Order;
use App\Services\PosOrderService;
use App\Services\TenantContextService;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Throwable;

#[Layout('layouts::app')]
#[Title('Riwayat & Validasi Order — Raya POS')]
class OrdersIndex extends Component
{
    use \App\Livewire\Concerns\FlashesErrorToast;

    public string $search = '';

    #[Url]
    public string $statusFilter = '';

    public ?int $selectedOrderId = null;

    public string $validateMethod = 'cash';

    public string $validateReference = '';

    public ?string $errorMessage = null;

    public function viewOrder(int $orderId, TenantContextService $ctx): void
    {
        $this->errorMessage = null;
        $order = Order::query()
            ->with('payments')
            ->where('tenant_id', $ctx->tenantId())
            ->findOrFail($orderId);

        $this->selectedOrderId = $order->id;
        $this->validateMethod = $order->payments->first()?->payment_method ?? 'cash';
        $this->validateReference = $order->payments->first()?->reference_number ?? '';
    }

    public function validatePayment(
        int $orderId,
        bool $completeImmediately,
        TenantContextService $ctx,
        PosOrderService $posService
    ): void {
        $this->errorMessage = null;
        if (! $ctx->hasPermission('pos.access')) {
            $this->errorMessage = 'Anda tidak memiliki izin kasir untuk memvalidasi pembayaran.';

            return;
        }

        $cashierId = $ctx->user()?->id;
        if (! $cashierId) {
            return;
        }

        try {
            $order = Order::query()
                ->where('tenant_id', $ctx->tenantId())
                ->when($ctx->branchId(), fn ($q, $bId) => $q->where('branch_id', $bId))
                ->findOrFail($orderId);

            $method = $this->selectedOrderId === $orderId ? $this->validateMethod : null;
            $ref = $this->selectedOrderId === $orderId ? $this->validateReference : null;

            $updated = $posService->confirmPayment($order, $cashierId, $method, $ref, $completeImmediately);
            session()->flash('status', "Order {$updated->order_number} berhasil divalidasi ({$updated->status}). Stok & jurnal telah diposting.");

            if ($this->selectedOrderId === $orderId) {
                $this->selectedOrderId = null;
            }
        } catch (Throwable $e) {
            $this->errorMessage = $e->getMessage();
        }
    }

    public function markCompleted(int $orderId, TenantContextService $ctx, PosOrderService $posService): void
    {
        $this->errorMessage = null;
        if (! $ctx->hasPermission('pos.access')) {
            $this->errorMessage = 'Anda tidak memiliki izin kasir.';

            return;
        }

        try {
            $order = Order::query()
                ->where('tenant_id', $ctx->tenantId())
                ->when($ctx->branchId(), fn ($q, $bId) => $q->where('branch_id', $bId))
                ->findOrFail($orderId);

            $updated = $posService->completeOrder($order);
            session()->flash('status', "Order {$updated->order_number} selesai diserahkan ke pelanggan.");

            if ($this->selectedOrderId === $orderId) {
                $this->selectedOrderId = null;
            }
        } catch (Throwable $e) {
            $this->errorMessage = $e->getMessage();
        }
    }

    public function cancelPendingOrder(int $orderId, TenantContextService $ctx, PosOrderService $posService): void
    {
        $this->errorMessage = null;
        if (! $ctx->hasPermission('pos.access')) {
            $this->errorMessage = 'Anda tidak memiliki izin kasir.';

            return;
        }

        try {
            $order = Order::query()
                ->where('tenant_id', $ctx->tenantId())
                ->when($ctx->branchId(), fn ($q, $bId) => $q->where('branch_id', $bId))
                ->findOrFail($orderId);

            $updated = $posService->cancelOrder($order);
            $msg = "Order {$updated->order_number} berhasil dibatalkan.";
            session()->flash('status', $msg);
            $this->dispatch('toast', icon: 'success', message: $msg);

            if ($this->selectedOrderId === $orderId) {
                $this->selectedOrderId = null;
            }
        } catch (Throwable $e) {
            $this->errorMessage = $e->getMessage();
        }
    }

    public function render(TenantContextService $ctx)
    {
        $tenantId = $ctx->tenantId();
        $branchId = $ctx->branchId();

        $pendingCount = Order::query()
            ->where('tenant_id', $tenantId)
            ->when($branchId, fn ($q) => $q->where('branch_id', $branchId))
            ->where('status', 'pending_payment')
            ->count();

        $orders = Order::query()
            ->with(['customer', 'cashier', 'branch', 'payments', 'items'])
            ->where('tenant_id', $tenantId)
            ->when($branchId, fn ($q) => $q->where('branch_id', $branchId))
            ->when($this->statusFilter !== '', fn ($q) => $q->where('status', $this->statusFilter))
            ->when($this->search !== '', fn ($q) => $q->where('order_number', 'like', '%'.$this->search.'%'))
            ->latest('ordered_at')
            ->limit(60)
            ->get();

        $selectedOrder = $this->selectedOrderId
            ? Order::query()->with(['items.addons', 'payments', 'customer', 'branch', 'cashier'])->where('tenant_id', $tenantId)->find($this->selectedOrderId)
            : null;

        return view('livewire.pages.orders-index', [
            'orders' => $orders,
            'pendingCount' => $pendingCount,
            'selectedOrder' => $selectedOrder,
            'canManagePos' => $ctx->hasPermission('pos.access'),
        ]);
    }
}
