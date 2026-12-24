<?php

namespace App\Livewire\Pages;

use App\Models\Branch;
use App\Models\Ingredient;
use App\Models\IngredientCost;
use App\Models\Stock;
use App\Models\StockAdjustment;
use App\Models\StockAdjustmentItem;
use App\Models\StockMovement;
use App\Models\StockTransfer;
use App\Models\StockTransferItem;
use App\Services\InventoryService;
use App\Services\TenantContextService;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Throwable;

#[Layout('layouts::app')]
#[Title('Inventori, Opname & Transfer — Raya POS')]
class InventoryManager extends Component
{
    use \App\Livewire\Concerns\FlashesErrorToast;

    #[Url]
    public string $tab = 'stocks';

    // New Ingredient
    public string $ingName = '';

    public string $ingSku = '';

    public string $ingUnit = 'gram';

    public float|string|null $ingMinStock = 0;

    public ?int $editIngId = null;

    public string $editIngName = '';

    public string $editIngSku = '';

    public string $editIngUnit = 'gram';

    public float|string|null $editIngMinStock = 0;

    // Stock Adjustment
    public string $adjReason = 'Stock Opname';

    public string $adjNotes = '';

    public ?int $adjIngredientId = null;

    public float|string|null $adjQtyChange = 0;

    // Stock Transfer
    public ?int $toBranchId = null;

    public ?int $trfIngredientId = null;

    public float|string|null $trfQty = 0;

    public ?string $errorMessage = null;

    public function createIngredient(TenantContextService $ctx): void
    {
        $tenantId = $ctx->tenantId();
        $branchId = $ctx->branchId();
        if (! $tenantId) {
            return;
        }
        $this->validate([
            'ingName' => ['required', 'string', 'max:140'],
            'ingSku' => ['required', 'string', 'max:60'],
            'ingUnit' => ['required', 'string', 'max:30'],
        ]);

        $ing = Ingredient::query()->create([
            'tenant_id' => $tenantId,
            'name' => $this->ingName,
            'sku' => strtoupper($this->ingSku),
            'unit' => $this->ingUnit,
        ]);

        foreach (Branch::query()->where('tenant_id', $tenantId)->get() as $branch) {
            Stock::query()->firstOrCreate(
                ['branch_id' => $branch->id, 'ingredient_id' => $ing->id],
                ['quantity' => 0, 'minimum_stock' => $this->ingMinStock, 'average_cost' => 0]
            );
        }

        $this->ingName = '';
        $this->ingSku = '';
        $this->ingMinStock = 0;
        session()->flash('status', 'Bahan baku '.$ing->name.' berhasil ditambahkan.');
    }

    public function startEditIngredient(int $ingredientId, TenantContextService $ctx): void
    {
        $ingredient = Ingredient::query()->where('tenant_id', $ctx->tenantId())->findOrFail($ingredientId);
        $stock = Stock::query()->where('branch_id', $ctx->branchId())->where('ingredient_id', $ingredient->id)->first();

        $this->editIngId = $ingredient->id;
        $this->editIngName = $ingredient->name;
        $this->editIngSku = $ingredient->sku;
        $this->editIngUnit = $ingredient->unit;
        $this->editIngMinStock = $stock ? (float) $stock->minimum_stock : 0;
    }

    public function updateIngredient(TenantContextService $ctx): void
    {
        if (! $ctx->hasPermission('inventory.manage') || ! $this->editIngId) {
            return;
        }

        $this->validate([
            'editIngName' => ['required', 'string', 'max:140'],
            'editIngSku' => ['required', 'string', 'max:60'],
            'editIngUnit' => ['required', 'string', 'max:30'],
            'editIngMinStock' => ['required', 'numeric', 'min:0'],
        ]);

        $ingredient = Ingredient::query()->where('tenant_id', $ctx->tenantId())->findOrFail($this->editIngId);
        $ingredient->update([
            'name' => $this->editIngName,
            'sku' => strtoupper($this->editIngSku),
            'unit' => $this->editIngUnit,
        ]);

        if ($ctx->branchId()) {
            Stock::query()->updateOrCreate(
                ['branch_id' => $ctx->branchId(), 'ingredient_id' => $ingredient->id],
                ['minimum_stock' => $this->editIngMinStock]
            );
        }

        $this->editIngId = null;
        $this->dispatch('toast', icon: 'success', message: 'Bahan baku berhasil diperbarui.');
    }

    public function cancelEditIngredient(): void
    {
        $this->editIngId = null;
    }

    public function deleteIngredient(int $ingredientId, TenantContextService $ctx): void
    {
        if (! $ctx->hasPermission('inventory.manage')) {
            return;
        }
        $tenantId = $ctx->tenantId();
        $ing = Ingredient::query()->where('tenant_id', $tenantId)->findOrFail($ingredientId);

        $inUse = DB::table('product_recipes')->where('ingredient_id', $ing->id)->exists()
            || DB::table('purchase_order_items')->where('ingredient_id', $ing->id)->exists()
            || DB::table('stock_movements')->where('ingredient_id', $ing->id)->exists()
            || DB::table('stock_adjustment_items')->where('ingredient_id', $ing->id)->exists()
            || DB::table('stock_transfer_items')->where('ingredient_id', $ing->id)->exists();

        if ($inUse) {
            $this->dispatch('toast', icon: 'error', message: 'Bahan tidak dapat dihapus karena sudah digunakan di resep atau transaksi stok.');

            return;
        }

        DB::transaction(function () use ($ing): void {
            DB::table('stocks')->where('ingredient_id', $ing->id)->delete();
            DB::table('ingredient_costs')->where('ingredient_id', $ing->id)->delete();
            $ing->delete();
        });

        $this->dispatch('toast', icon: 'success', message: "Bahan {$ing->name} berhasil dihapus.");
    }

    public function submitAdjustment(TenantContextService $ctx, InventoryService $inventory): void
    {
        $this->errorMessage = null;
        $branchId = $ctx->branchId();
        $tenantId = $ctx->tenantId();
        if (! $branchId || ! $tenantId) {
            return;
        }

        $this->validate([
            'adjReason' => ['required', 'string', 'max:80'],
            'adjIngredientId' => ['required', 'exists:ingredients,id'],
            'adjQtyChange' => ['required', 'numeric', 'not_in:0'],
        ]);

        Ingredient::query()->where('tenant_id', $tenantId)->findOrFail($this->adjIngredientId);

        try {
            $count = StockAdjustment::query()->where('branch_id', $branchId)->count() + 1;
            $adj = StockAdjustment::query()->create([
                'branch_id' => $branchId,
                'adjustment_number' => sprintf('ADJ-%d-%04d', $branchId, $count),
                'reason' => $this->adjReason,
                'notes' => $this->adjNotes ?: null,
                'status' => 'draft',
            ]);

            StockAdjustmentItem::query()->create([
                'adjustment_id' => $adj->id,
                'ingredient_id' => $this->adjIngredientId,
                'quantity_change' => $this->adjQtyChange,
            ]);

            $inventory->postAdjustment($adj, $ctx->user()?->id);
            $this->adjQtyChange = 0;
            $this->adjNotes = '';
            session()->flash('status', 'Penyesuaian stok '.$adj->adjustment_number.' berhasil diposting.');
        } catch (Throwable $e) {
            $this->errorMessage = $e->getMessage();
        }
    }

    public function submitTransfer(TenantContextService $ctx, InventoryService $inventory): void
    {
        $this->errorMessage = null;
        $tenantId = $ctx->tenantId();
        $fromBranchId = $ctx->branchId();
        if (! $tenantId || ! $fromBranchId) {
            return;
        }

        $this->validate([
            'toBranchId' => ['required', 'exists:branches,id'],
            'trfIngredientId' => ['required', 'exists:ingredients,id'],
            'trfQty' => ['required', 'numeric', 'gt:0'],
        ]);

        try {
            $count = StockTransfer::query()->where('tenant_id', $tenantId)->count() + 1;
            $transfer = StockTransfer::query()->create([
                'tenant_id' => $tenantId,
                'from_branch_id' => $fromBranchId,
                'to_branch_id' => $this->toBranchId,
                'transfer_number' => sprintf('TRF-%s-%04d', now()->format('Ymd'), $count),
                'status' => 'draft',
            ]);

            StockTransferItem::query()->create([
                'stock_transfer_id' => $transfer->id,
                'ingredient_id' => $this->trfIngredientId,
                'quantity' => $this->trfQty,
            ]);

            $inventory->completeTransfer($transfer);
            $this->trfQty = 0;
            session()->flash('status', 'Transfer stok '.$transfer->transfer_number.' selesai diproses.');
        } catch (Throwable $e) {
            $this->errorMessage = $e->getMessage();
        }
    }

    public function render(TenantContextService $ctx)
    {
        $tenantId = $ctx->tenantId();
        $branch = $ctx->branch();
        $otherBranches = Branch::query()->where('tenant_id', $tenantId)->where('id', '!=', $branch?->id)->where('is_active', true)->get();

        $ingredients = Ingredient::query()->where('tenant_id', $tenantId)->orderBy('name')->get();
        $stocks = Stock::query()->with('ingredient')->where('branch_id', $branch?->id)->get();
        $movements = StockMovement::query()->with('ingredient')->where('branch_id', $branch?->id)->latest('id')->limit(30)->get();
        $costs = IngredientCost::query()->with('ingredient')->where('branch_id', $branch?->id)->latest('id')->limit(20)->get();
        $adjustments = StockAdjustment::query()->with(['items.ingredient', 'adjuster'])->where('branch_id', $branch?->id)->latest('id')->limit(20)->get();
        $transfers = StockTransfer::query()
            ->with(['fromBranch', 'toBranch', 'items.ingredient'])
            ->where('tenant_id', $tenantId)
            ->when($branch?->id, fn ($q) => $q->where(fn ($sub) => $sub->where('from_branch_id', $branch->id)->orWhere('to_branch_id', $branch->id)))
            ->latest('id')
            ->limit(20)
            ->get();

        return view('livewire.pages.inventory-manager', [
            'branch' => $branch,
            'otherBranches' => $otherBranches,
            'ingredients' => $ingredients,
            'stocks' => $stocks,
            'movements' => $movements,
            'costs' => $costs,
            'adjustments' => $adjustments,
            'transfers' => $transfers,
        ]);
    }
}
