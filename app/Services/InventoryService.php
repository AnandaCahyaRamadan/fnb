<?php

namespace App\Services;

use App\Models\IngredientCost;
use App\Models\Order;
use App\Models\Product;
use App\Models\ProductRecipe;
use App\Models\PurchaseOrder;
use App\Models\Stock;
use App\Models\StockAdjustment;
use App\Models\StockMovement;
use App\Models\StockTransfer;
use App\Models\Tenant;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use RuntimeException;

class InventoryService
{
    public function __construct(
        public AccountingService $accountingService,
    ) {}

    public function receivePurchaseOrder(
        PurchaseOrder $purchaseOrder,
        ?int $userId = null,
        bool $payNow = false,
        string $paymentMethod = 'cash'
    ): PurchaseOrder {
        return DB::transaction(function () use ($purchaseOrder, $userId, $payNow, $paymentMethod): PurchaseOrder {
            $po = PurchaseOrder::query()
                ->with(['items.ingredient', 'branch.tenant', 'supplier'])
                ->lockForUpdate()
                ->findOrFail($purchaseOrder->id);

            if ($po->status === 'received') {
                return $po;
            }

            if ($po->status === 'cancelled') {
                throw new InvalidArgumentException('Purchase Order yang dibatalkan tidak dapat diterima.');
            }

            if ($po->branch->tenant_id !== $po->tenant_id) {
                throw new InvalidArgumentException('Cabang PO tidak sesuai dengan tenant.');
            }

            $totalValue = 0.0;
            $now = now();

            foreach ($po->items as $item) {
                $qty = (float) $item->quantity;
                $unitCost = (float) $item->unit_price;
                $lineTotal = $qty * $unitCost;
                $totalValue += $lineTotal;

                $stock = Stock::query()->firstOrCreate(
                    ['branch_id' => $po->branch_id, 'ingredient_id' => $item->ingredient_id],
                    ['quantity' => 0, 'minimum_stock' => 0, 'average_cost' => 0]
                );

                $stock = Stock::query()->lockForUpdate()->findOrFail($stock->id);

                $oldQty = max(0.0, (float) $stock->quantity);
                $oldAvg = (float) $stock->average_cost;
                $newQty = (float) $stock->quantity + $qty;
                $newAvg = ($oldQty + $qty) > 0
                    ? (($oldQty * $oldAvg) + ($qty * $unitCost)) / ($oldQty + $qty)
                    : $unitCost;

                $stock->update([
                    'quantity' => round($newQty, 4),
                    'average_cost' => round($newAvg, 4),
                ]);

                StockMovement::query()->create([
                    'branch_id' => $po->branch_id,
                    'ingredient_id' => $item->ingredient_id,
                    'movement_type' => 'in',
                    'reference_type' => PurchaseOrder::class,
                    'reference_id' => $po->id,
                    'quantity' => $qty,
                    'created_at' => $now,
                ]);

                IngredientCost::query()->create([
                    'branch_id' => $po->branch_id,
                    'ingredient_id' => $item->ingredient_id,
                    'purchase_order_item_id' => $item->id,
                    'quantity' => $qty,
                    'unit_cost' => $unitCost,
                    'total_cost' => round($lineTotal, 4),
                    'effective_date' => $now->toDateString(),
                    'created_at' => $now,
                ]);
            }

            $po->update([
                'status' => 'received',
                'payment_status' => $payNow ? 'paid' : 'unpaid',
                'received_at' => $now,
            ]);

            if ($totalValue > 0) {
                $inventoryAcc = $this->accountingService->accountByCode($po->tenant_id, '1101');
                $creditCode = $payNow ? ($paymentMethod === 'bank' ? '1002' : '1001') : '2001';
                $creditAcc = $this->accountingService->accountByCode($po->tenant_id, $creditCode);

                $this->accountingService->postJournal(
                    tenantId: $po->tenant_id,
                    branchId: $po->branch_id,
                    createdBy: $userId,
                    transactionType: 'purchase',
                    transactionDate: $now->toDateString(),
                    description: 'Penerimaan PO '.$po->order_number.' ('.$po->supplier->name.')',
                    lines: [
                        ['account_id' => $inventoryAcc->id, 'debit' => round($totalValue, 2), 'credit' => 0],
                        ['account_id' => $creditAcc->id, 'debit' => 0, 'credit' => round($totalValue, 2)],
                    ],
                    sourceType: PurchaseOrder::class,
                    sourceId: $po->id,
                    idempotencyKey: 'po-receive-'.$po->id,
                );
            }

            return $po->fresh(['items.ingredient', 'supplier', 'branch']);
        });
    }

    public function payPurchaseOrder(PurchaseOrder $purchaseOrder, ?int $userId = null, string $paymentMethod = 'bank'): PurchaseOrder
    {
        return DB::transaction(function () use ($purchaseOrder, $userId, $paymentMethod): PurchaseOrder {
            $po = PurchaseOrder::query()->with('items', 'supplier')->lockForUpdate()->findOrFail($purchaseOrder->id);
            if ($po->status !== 'received') {
                throw new InvalidArgumentException('PO harus diterima terlebih dahulu sebelum pembayaran utang dicatat.');
            }
            if ($po->payment_status === 'paid') {
                return $po;
            }

            $totalValue = round($po->totalAmount(), 2);
            $po->update(['payment_status' => 'paid']);

            if ($totalValue > 0) {
                $apAcc = $this->accountingService->accountByCode($po->tenant_id, '2001');
                $cashAcc = $this->accountingService->accountByCode($po->tenant_id, $paymentMethod === 'cash' ? '1001' : '1002');

                $this->accountingService->postJournal(
                    tenantId: $po->tenant_id,
                    branchId: $po->branch_id,
                    createdBy: $userId,
                    transactionType: 'purchase_payment',
                    transactionDate: now()->toDateString(),
                    description: 'Pelunasan Utang PO '.$po->order_number.' ('.$po->supplier->name.')',
                    lines: [
                        ['account_id' => $apAcc->id, 'debit' => $totalValue, 'credit' => 0],
                        ['account_id' => $cashAcc->id, 'debit' => 0, 'credit' => $totalValue],
                    ],
                    sourceType: PurchaseOrder::class,
                    sourceId: $po->id,
                    idempotencyKey: 'po-pay-'.$po->id,
                );
            }

            return $po->fresh();
        });
    }

    public function deductForOrder(Order $order): float
    {
        return DB::transaction(function () use ($order): float {
            $alreadyDeducted = StockMovement::query()
                ->where('reference_type', Order::class)
                ->where('reference_id', $order->id)
                ->exists();

            $order->loadMissing(['items.product', 'tenant']);

            if ($alreadyDeducted) {
                return (float) $order->items->sum('total_cost');
            }

            $totalOrderCost = 0.0;

            foreach ($order->items as $item) {
                if (! $item->product || ! $item->product->track_stock) {
                    continue;
                }

                $lineTotalCost = $this->deductRecipeLines(
                    $order->tenant,
                    (int) $order->branch_id,
                    (int) $item->product_id,
                    $item->variant_id ? (int) $item->variant_id : null,
                    (int) $item->quantity,
                    Order::class,
                    (int) $order->id
                );

                $unitCost = (int) $item->quantity > 0 ? round($lineTotalCost / (int) $item->quantity, 4) : 0.0;
                $item->update([
                    'unit_cost' => $unitCost,
                    'total_cost' => $lineTotalCost,
                ]);
                $totalOrderCost += $lineTotalCost;
            }

            return round($totalOrderCost, 2);
        });
    }

    /**
     * Deduct branch stock based on a product's recipe for non-order references (e.g. loyalty reward redemption).
     */
    public function deductRecipeForProduct(
        Tenant $tenant,
        int $branchId,
        int $productId,
        ?int $variantId,
        int $quantity,
        string $referenceType,
        int $referenceId
    ): float {
        return DB::transaction(function () use ($tenant, $branchId, $productId, $variantId, $quantity, $referenceType, $referenceId): float {
            $alreadyDeducted = StockMovement::query()
                ->where('reference_type', $referenceType)
                ->where('reference_id', $referenceId)
                ->exists();

            if ($alreadyDeducted) {
                return 0.0;
            }

            $product = Product::query()->find($productId);
            if (! $product || ! $product->track_stock) {
                return 0.0;
            }

            return round($this->deductRecipeLines(
                $tenant,
                $branchId,
                $productId,
                $variantId,
                $quantity,
                $referenceType,
                $referenceId
            ), 2);
        });
    }

    private function deductRecipeLines(
        Tenant $tenant,
        int $branchId,
        int $productId,
        ?int $variantId,
        int $quantity,
        string $referenceType,
        int $referenceId
    ): float {
        $allowNegative = $tenant->setting('allow_negative_stock', '0') === '1';
        $now = now();

        $recipes = collect();
        if ($variantId) {
            $recipes = ProductRecipe::query()
                ->where('product_id', $productId)
                ->where('variant_id', $variantId)
                ->get();
        }

        if ($recipes->isEmpty()) {
            $recipes = ProductRecipe::query()
                ->where('product_id', $productId)
                ->whereNull('variant_id')
                ->get();
        }

        $unitCost = 0.0;

        foreach ($recipes as $recipe) {
            $neededQty = (float) $recipe->quantity * $quantity;

            $stock = Stock::query()->firstOrCreate(
                ['branch_id' => $branchId, 'ingredient_id' => $recipe->ingredient_id],
                ['quantity' => 0, 'minimum_stock' => 0, 'average_cost' => 0]
            );
            $stock = Stock::query()->lockForUpdate()->findOrFail($stock->id);

            if (! $allowNegative && (float) $stock->quantity < $neededQty) {
                $ingredientName = $recipe->ingredient?->name ?? 'Bahan';
                throw new RuntimeException("Stok {$ingredientName} tidak mencukupi (tersisa {$stock->quantity}, butuh {$neededQty}).");
            }

            $avgCost = (float) $stock->average_cost;
            $unitCost += (float) $recipe->quantity * $avgCost;

            $stock->update([
                'quantity' => round((float) $stock->quantity - $neededQty, 4),
            ]);

            StockMovement::query()->create([
                'branch_id' => $branchId,
                'ingredient_id' => $recipe->ingredient_id,
                'movement_type' => 'out',
                'reference_type' => $referenceType,
                'reference_id' => $referenceId,
                'quantity' => -$neededQty,
                'created_at' => $now,
            ]);
        }

        return round($unitCost * $quantity, 4);
    }

    public function postAdjustment(StockAdjustment $adjustment, ?int $userId = null): StockAdjustment
    {
        return DB::transaction(function () use ($adjustment, $userId): StockAdjustment {
            $adj = StockAdjustment::query()
                ->with(['items.ingredient', 'branch.tenant'])
                ->lockForUpdate()
                ->findOrFail($adjustment->id);

            if ($adj->status === 'posted') {
                return $adj;
            }

            $allowNegative = $adj->branch->tenant->setting('allow_negative_stock', '0') === '1';
            $valueDelta = 0.0;
            $now = now();

            foreach ($adj->items as $item) {
                $delta = (float) $item->quantity_change;
                $stock = Stock::query()->firstOrCreate(
                    ['branch_id' => $adj->branch_id, 'ingredient_id' => $item->ingredient_id],
                    ['quantity' => 0, 'minimum_stock' => 0, 'average_cost' => 0]
                );
                $stock = Stock::query()->lockForUpdate()->findOrFail($stock->id);

                $newQty = (float) $stock->quantity + $delta;
                if (! $allowNegative && $newQty < 0) {
                    throw new RuntimeException('Penyesuaian menyebabkan stok negatif untuk '.$item->ingredient->name.'.');
                }

                $stock->update(['quantity' => round($newQty, 4)]);
                $valueDelta += $delta * (float) $stock->average_cost;

                StockMovement::query()->create([
                    'branch_id' => $adj->branch_id,
                    'ingredient_id' => $item->ingredient_id,
                    'movement_type' => $delta >= 0 ? 'adjustment_in' : 'adjustment_out',
                    'reference_type' => StockAdjustment::class,
                    'reference_id' => $adj->id,
                    'quantity' => $delta,
                    'created_at' => $now,
                ]);
            }

            $adj->update([
                'status' => 'posted',
                'adjusted_by' => $userId,
                'adjusted_at' => $now,
            ]);

            $absDelta = round(abs($valueDelta), 2);
            if ($absDelta > 0) {
                $inventoryAcc = $this->accountingService->accountByCode($adj->branch->tenant_id, '1101');
                $adjExpenseAcc = $this->accountingService->accountByCode($adj->branch->tenant_id, '5104');

                $lines = $valueDelta >= 0
                    ? [
                        ['account_id' => $inventoryAcc->id, 'debit' => $absDelta, 'credit' => 0],
                        ['account_id' => $adjExpenseAcc->id, 'debit' => 0, 'credit' => $absDelta],
                    ]
                    : [
                        ['account_id' => $adjExpenseAcc->id, 'debit' => $absDelta, 'credit' => 0],
                        ['account_id' => $inventoryAcc->id, 'debit' => 0, 'credit' => $absDelta],
                    ];

                $this->accountingService->postJournal(
                    tenantId: $adj->branch->tenant_id,
                    branchId: $adj->branch_id,
                    createdBy: $userId,
                    transactionType: 'stock_adjustment',
                    transactionDate: $now->toDateString(),
                    description: 'Penyesuaian Stok '.$adj->adjustment_number.' ('.$adj->reason.')',
                    lines: $lines,
                    sourceType: StockAdjustment::class,
                    sourceId: $adj->id,
                    idempotencyKey: 'stock-adj-'.$adj->id,
                );
            }

            return $adj->fresh(['items.ingredient', 'branch']);
        });
    }

    public function completeTransfer(StockTransfer $transfer): StockTransfer
    {
        return DB::transaction(function () use ($transfer): StockTransfer {
            $tr = StockTransfer::query()
                ->with(['items.ingredient', 'fromBranch', 'toBranch', 'tenant'])
                ->lockForUpdate()
                ->findOrFail($transfer->id);

            if ($tr->status === 'completed') {
                return $tr;
            }

            if ($tr->from_branch_id === $tr->to_branch_id) {
                throw new InvalidArgumentException('Cabang asal dan cabang tujuan tidak boleh sama.');
            }

            if ($tr->fromBranch->tenant_id !== $tr->tenant_id || $tr->toBranch->tenant_id !== $tr->tenant_id) {
                throw new InvalidArgumentException('Cabang transfer harus berasal dari tenant yang sama.');
            }

            $allowNegative = $tr->tenant->setting('allow_negative_stock', '0') === '1';
            $now = now();

            foreach ($tr->items as $item) {
                $qty = (float) $item->quantity;

                $fromStock = Stock::query()->firstOrCreate(
                    ['branch_id' => $tr->from_branch_id, 'ingredient_id' => $item->ingredient_id],
                    ['quantity' => 0, 'minimum_stock' => 0, 'average_cost' => 0]
                );
                $fromStock = Stock::query()->lockForUpdate()->findOrFail($fromStock->id);

                if (! $allowNegative && (float) $fromStock->quantity < $qty) {
                    throw new RuntimeException('Stok '.$item->ingredient->name.' di cabang asal tidak mencukupi.');
                }

                $unitCost = (float) $fromStock->average_cost;
                $fromStock->update([
                    'quantity' => round((float) $fromStock->quantity - $qty, 4),
                ]);

                StockMovement::query()->create([
                    'branch_id' => $tr->from_branch_id,
                    'ingredient_id' => $item->ingredient_id,
                    'movement_type' => 'transfer_out',
                    'reference_type' => StockTransfer::class,
                    'reference_id' => $tr->id,
                    'quantity' => -$qty,
                    'created_at' => $now,
                ]);

                $toStock = Stock::query()->firstOrCreate(
                    ['branch_id' => $tr->to_branch_id, 'ingredient_id' => $item->ingredient_id],
                    ['quantity' => 0, 'minimum_stock' => 0, 'average_cost' => $unitCost]
                );
                $toStock = Stock::query()->lockForUpdate()->findOrFail($toStock->id);

                $oldToQty = max(0.0, (float) $toStock->quantity);
                $oldToAvg = (float) $toStock->average_cost;
                $newToQty = (float) $toStock->quantity + $qty;
                $newToAvg = ($oldToQty + $qty) > 0
                    ? (($oldToQty * $oldToAvg) + ($qty * $unitCost)) / ($oldToQty + $qty)
                    : $unitCost;

                $toStock->update([
                    'quantity' => round($newToQty, 4),
                    'average_cost' => round($newToAvg, 4),
                ]);

                StockMovement::query()->create([
                    'branch_id' => $tr->to_branch_id,
                    'ingredient_id' => $item->ingredient_id,
                    'movement_type' => 'transfer_in',
                    'reference_type' => StockTransfer::class,
                    'reference_id' => $tr->id,
                    'quantity' => $qty,
                    'created_at' => $now,
                ]);
            }

            $tr->update([
                'status' => 'completed',
                'transferred_at' => $now,
            ]);

            return $tr->fresh(['items.ingredient', 'fromBranch', 'toBranch']);
        });
    }
}
