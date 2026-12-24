<?php

namespace App\Livewire\Pages;

use App\Models\Ingredient;
use App\Models\PurchaseOrder;
use App\Models\PurchaseOrderItem;
use App\Models\Supplier;
use App\Services\InventoryService;
use App\Services\TenantContextService;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Throwable;

#[Layout('layouts::app')]
#[Title('Pembelian & Supplier — Raya POS')]
class PurchaseManager extends Component
{
    use \App\Livewire\Concerns\FlashesErrorToast;

    public string $supName = '';

    public string $supPhone = '';

    public string $supAddress = '';

    public ?int $poSupplierId = null;

    /** @var array<int, array{ingredient_id: int|string, quantity: float, unit_price: float}> */
    public array $poItems = [
        ['ingredient_id' => '', 'quantity' => 1, 'unit_price' => 0],
    ];

    public string $receivePaymentMode = 'unpaid';

    public string $paymentSource = 'bank';

    public ?string $errorMessage = null;

    public function createSupplier(TenantContextService $ctx): void
    {
        $tenantId = $ctx->tenantId();
        if (! $tenantId) {
            return;
        }
        $this->validate(['supName' => ['required', 'string', 'max:140']]);
        $sup = Supplier::query()->create([
            'tenant_id' => $tenantId,
            'name' => $this->supName,
            'phone' => $this->supPhone ?: null,
            'address' => $this->supAddress ?: null,
        ]);
        $this->poSupplierId = $sup->id;
        $this->supName = '';
        $this->supPhone = '';
        $this->supAddress = '';
        session()->flash('status', 'Supplier berhasil ditambahkan.');
    }

    public function addPoRow(): void
    {
        $this->poItems[] = ['ingredient_id' => '', 'quantity' => 1, 'unit_price' => 0];
    }

    public function removePoRow(int $index): void
    {
        if (count($this->poItems) > 1) {
            unset($this->poItems[$index]);
            $this->poItems = array_values($this->poItems);
        }
    }

    public function createPurchaseOrder(TenantContextService $ctx): void
    {
        $this->errorMessage = null;
        $tenantId = $ctx->tenantId();
        $branch = $ctx->branch();
        if (! $tenantId || ! $branch) {
            return;
        }

        $this->validate([
            'poSupplierId' => ['required', 'exists:suppliers,id'],
            'poItems.*.ingredient_id' => ['required', 'exists:ingredients,id'],
            'poItems.*.quantity' => ['required', 'numeric', 'gt:0'],
            'poItems.*.total_price' => ['required', 'numeric', 'min:0'],
        ]);

        $count = PurchaseOrder::query()->where('tenant_id', $tenantId)->count() + 1;
        $po = PurchaseOrder::query()->create([
            'tenant_id' => $tenantId,
            'branch_id' => $branch->id,
            'supplier_id' => $this->poSupplierId,
            'order_number' => sprintf('PO-%s-%04d', $branch->code, $count),
            'status' => 'draft',
            'payment_status' => 'unpaid',
            'ordered_at' => now(),
        ]);

        foreach ($this->poItems as $row) {
            $qty = max(0.0001, (float) $row['quantity']);
            $unitPrice = round((float) ($row['total_price'] ?? 0) / $qty, 2);

            PurchaseOrderItem::query()->create([
                'purchase_order_id' => $po->id,
                'ingredient_id' => $row['ingredient_id'],
                'quantity' => $row['quantity'],
                'unit_price' => $unitPrice,
            ]);
        }

        $this->poItems = [['ingredient_id' => '', 'quantity' => 1, 'total_price' => 0]];
        session()->flash('status', 'Purchase Order '.$po->order_number.' dibuat (status Draft — stok belum bertambah sampai barang diterima).');
    }

    public function receivePo(int $poId, bool $payNow, TenantContextService $ctx, InventoryService $inventory): void
    {
        $this->errorMessage = null;
        try {
            $po = PurchaseOrder::query()->where('tenant_id', $ctx->tenantId())->findOrFail($poId);
            $inventory->receivePurchaseOrder($po, $ctx->user()?->id, $payNow, $this->paymentSource);
            session()->flash('status', 'PO '.$po->order_number.' diterima! Stok, Moving Average Cost, dan Jurnal Pembelian telah diperbarui.');
        } catch (Throwable $e) {
            $this->errorMessage = $e->getMessage();
        }
    }

    public function payPo(int $poId, TenantContextService $ctx, InventoryService $inventory): void
    {
        $this->errorMessage = null;
        try {
            $po = PurchaseOrder::query()->where('tenant_id', $ctx->tenantId())->findOrFail($poId);
            $inventory->payPurchaseOrder($po, $ctx->user()?->id, $this->paymentSource);
            session()->flash('status', 'Utang PO '.$po->order_number.' telah dilunasi & dijurnal.');
        } catch (Throwable $e) {
            $this->errorMessage = $e->getMessage();
        }
    }

    public function cancelPo(int $poId, TenantContextService $ctx): void
    {
        $this->errorMessage = null;
        $po = PurchaseOrder::query()->where('tenant_id', $ctx->tenantId())->findOrFail($poId);

        if ($po->status !== 'draft') {
            $this->dispatch('toast', icon: 'error', message: 'Hanya PO berstatus Draft yang bisa dibatalkan.');

            return;
        }

        $po->update(['status' => 'cancelled']);
        $this->dispatch('toast', icon: 'success', message: "PO {$po->order_number} berhasil dibatalkan.");
    }

    public function render(TenantContextService $ctx)
    {
        $tenantId = $ctx->tenantId();
        $branch = $ctx->branch();

        return view('livewire.pages.purchase-manager', [
            'branch' => $branch,
            'suppliers' => Supplier::query()->where('tenant_id', $tenantId)->orderBy('name')->get(),
            'ingredients' => Ingredient::query()->where('tenant_id', $tenantId)->orderBy('name')->get(),
            'purchaseOrders' => PurchaseOrder::query()
                ->with(['supplier', 'branch', 'items.ingredient'])
                ->where('tenant_id', $tenantId)
                ->when($branch, fn ($q) => $q->where('branch_id', $branch->id))
                ->latest('id')
                ->get(),
        ]);
    }
}
