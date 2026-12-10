<?php

namespace App\Services;

use App\Models\Branch;
use App\Models\Customer;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\OrderItemAddon;
use App\Models\Payment;
use App\Models\Product;
use App\Models\ProductAddon;
use App\Models\ProductVariant;
use App\Models\Tenant;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class PosOrderService
{
    public function __construct(
        public InventoryService $inventoryService,
        public LoyaltyService $loyaltyService,
        public AccountingService $accountingService,
        public SubscriptionGuardService $subscriptionGuard,
    ) {}

    /**
     * Direct POS checkout (immediately paid and completed by cashier).
     *
     * @param  array<int, array{product_id: int, variant_id?: int|null, quantity: int, addon_ids?: array<int, int>}>  $cartItems
     * @param  array<int, array{method: string, amount: float, reference?: string|null}>  $payments
     */
    public function checkout(
        int $tenantId,
        int $branchId,
        ?int $cashierId,
        ?int $customerId,
        string $orderType,
        array $cartItems,
        array $payments,
        float $discount = 0.0,
        float $taxRate = 0.11,
        string $source = 'pos',
    ): Order {
        return DB::transaction(function () use (
            $tenantId,
            $branchId,
            $cashierId,
            $customerId,
            $orderType,
            $cartItems,
            $payments,
            $discount,
            $taxRate,
            $source
        ): Order {
            $order = $this->createOrderWithItems(
                tenantId: $tenantId,
                branchId: $branchId,
                cashierId: $cashierId,
                customerId: $customerId,
                orderType: $orderType,
                cartItems: $cartItems,
                discount: $discount,
                taxRate: $taxRate,
                source: $source,
            );

            $total = (float) $order->total;
            $totalPaid = round(collect($payments)->sum(fn (array $p): float => (float) ($p['amount'] ?? 0)), 2);
            if ($totalPaid < $total) {
                throw new InvalidArgumentException('Total pembayaran kurang dari tagihan order.');
            }
            if ($totalPaid > $total) {
                throw new InvalidArgumentException('Total pembayaran tercatat tidak boleh melebihi total tagihan.');
            }

            $now = now();
            foreach ($payments as $index => $paymentData) {
                $amount = round((float) $paymentData['amount'], 2);
                if ($amount <= 0) {
                    continue;
                }
                Payment::query()->create([
                    'order_id' => $order->id,
                    'payment_number' => 'PAY-'.$order->id.'-'.($index + 1).'-'.strtoupper(substr(md5((string) microtime(true).$index), 0, 4)),
                    'payment_method' => $paymentData['method'],
                    'amount' => $amount,
                    'reference_number' => $paymentData['reference'] ?? null,
                    'status' => 'paid',
                    'paid_at' => $now,
                ]);
            }

            $order->update(['status' => 'completed']);

            $this->postFulfillmentEffects($order->fresh(['items.product', 'payments']), $cashierId);
            $this->loyaltyService->awardPointsForOrder($order->fresh());

            return $order->fresh(['items.addons', 'payments', 'customer', 'branch', 'cashier']);
        });
    }

    /**
     * Customer storefront order (created as pending_payment awaiting cashier validation).
     *
     * @param  array<int, array{product_id: int, variant_id?: int|null, quantity: int, addon_ids?: array<int, int>}>  $cartItems
     */
    public function placeStorefrontOrder(
        int $tenantId,
        int $branchId,
        ?int $customerId,
        string $orderType,
        array $cartItems,
        string $paymentMethod,
        float $taxRate = 0.11,
        ?string $reference = null,
    ): Order {
        return DB::transaction(function () use (
            $tenantId,
            $branchId,
            $customerId,
            $orderType,
            $cartItems,
            $paymentMethod,
            $taxRate,
            $reference
        ): Order {
            $order = $this->createOrderWithItems(
                tenantId: $tenantId,
                branchId: $branchId,
                cashierId: null,
                customerId: $customerId,
                orderType: $orderType,
                cartItems: $cartItems,
                discount: 0.0,
                taxRate: $taxRate,
                source: 'storefront',
            );

            Payment::query()->create([
                'order_id' => $order->id,
                'payment_number' => 'PAY-'.$order->id.'-1-'.strtoupper(substr(md5((string) microtime(true)), 0, 4)),
                'payment_method' => $paymentMethod,
                'amount' => (float) $order->total,
                'reference_number' => $reference,
                'status' => 'pending',
                'paid_at' => null,
            ]);

            return $order->fresh(['items.addons', 'payments', 'customer', 'branch']);
        });
    }

    /**
     * Save a POS order as an Open Bill (pending_payment) to be paid later.
     *
     * @param  array<int, array<string, mixed>>  $cartItems
     */
    public function saveOpenBill(
        int $tenantId,
        int $branchId,
        int $cashierId,
        ?int $customerId,
        string $orderType,
        array $cartItems,
        float $discount = 0.0,
        float $taxRate = 0.11,
    ): Order {
        return DB::transaction(function () use (
            $tenantId,
            $branchId,
            $cashierId,
            $customerId,
            $orderType,
            $cartItems,
            $discount,
            $taxRate
        ): Order {
            $order = $this->createOrderWithItems(
                tenantId: $tenantId,
                branchId: $branchId,
                cashierId: $cashierId,
                customerId: $customerId,
                orderType: $orderType,
                cartItems: $cartItems,
                discount: $discount,
                taxRate: $taxRate,
                source: 'pos',
            );

            Payment::query()->create([
                'order_id' => $order->id,
                'payment_number' => 'PAY-'.$order->id.'-1-'.strtoupper(substr(md5((string) microtime(true)), 0, 4)),
                'payment_method' => 'cash',
                'amount' => (float) $order->total,
                'reference_number' => 'OPEN_BILL',
                'status' => 'pending',
                'paid_at' => null,
            ]);

            return $order->fresh(['items.addons', 'payments', 'customer', 'branch']);
        });
    }

    /**
     * Cashier validates customer payment: pending_payment -> paid (or completed).
     */
    public function confirmPayment(
        Order $order,
        int $cashierId,
        ?string $paymentMethod = null,
        ?string $reference = null,
        bool $completeImmediately = false,
    ): Order {
        return DB::transaction(function () use ($order, $cashierId, $paymentMethod, $reference, $completeImmediately): Order {
            $locked = Order::query()->with('payments')->lockForUpdate()->findOrFail($order->id);

            if ($locked->status !== 'pending_payment') {
                throw new InvalidArgumentException('Hanya order berstatus pending_payment yang dapat divalidasi.');
            }

            $now = now();
            foreach ($locked->payments as $payment) {
                $updates = [
                    'status' => 'paid',
                    'paid_at' => $now,
                ];
                if ($paymentMethod !== null) {
                    $updates['payment_method'] = $paymentMethod;
                }
                if ($reference !== null && $reference !== '') {
                    $updates['reference_number'] = $reference;
                }
                $payment->update($updates);
            }

            $locked->update([
                'cashier_id' => $cashierId,
                'status' => $completeImmediately ? 'completed' : 'paid',
            ]);

            $this->postFulfillmentEffects($locked->fresh(['items.product', 'payments']), $cashierId);

            if ($completeImmediately) {
                $this->loyaltyService->awardPointsForOrder($locked->fresh());
            }

            return $locked->fresh(['items.addons', 'payments', 'customer', 'branch', 'cashier']);
        });
    }

    /**
     * Mark a paid order as completed (handed to customer) and award loyalty points.
     */
    public function completeOrder(Order $order): Order
    {
        return DB::transaction(function () use ($order): Order {
            $locked = Order::query()->lockForUpdate()->findOrFail($order->id);

            if ($locked->status === 'completed') {
                return $locked;
            }

            if ($locked->status !== 'paid') {
                throw new InvalidArgumentException('Order harus berstatus paid sebelum dapat diselesaikan.');
            }

            $locked->update(['status' => 'completed']);
            $this->loyaltyService->awardPointsForOrder($locked->fresh());

            return $locked->fresh(['items.addons', 'payments', 'customer', 'branch', 'cashier']);
        });
    }

    /**
     * Cancel an unpaid/pending order without affecting stock or journals.
     */
    public function cancelOrder(Order $order): Order
    {
        return DB::transaction(function () use ($order): Order {
            $locked = Order::query()->with('payments')->lockForUpdate()->findOrFail($order->id);

            if ($locked->status !== 'pending_payment') {
                throw new InvalidArgumentException('Hanya order berstatus pending_payment yang dapat dibatalkan.');
            }

            foreach ($locked->payments as $payment) {
                $payment->update(['status' => 'cancelled']);
            }

            $locked->update(['status' => 'cancelled']);

            return $locked->fresh(['payments']);
        });
    }

    /**
     * @param  array<int, array{product_id: int, variant_id?: int|null, quantity: int, addon_ids?: array<int, int>}>  $cartItems
     */
    private function createOrderWithItems(
        int $tenantId,
        int $branchId,
        ?int $cashierId,
        ?int $customerId,
        string $orderType,
        array $cartItems,
        float $discount,
        float $taxRate,
        string $source,
    ): Order {
        if (empty($cartItems)) {
            throw new InvalidArgumentException('Keranjang belanja masih kosong.');
        }

        $tenant = Tenant::query()->findOrFail($tenantId);
        $subEval = $this->subscriptionGuard->evaluate($tenant);
        if (! $subEval['allowed']) {
            throw new InvalidArgumentException($subEval['message'] ?? 'Langganan tenant tidak aktif.');
        }

        $branch = Branch::query()
            ->where('tenant_id', $tenantId)
            ->where('id', $branchId)
            ->where('is_active', true)
            ->firstOrFail();

        if ($customerId !== null) {
            Customer::query()
                ->where('tenant_id', $tenantId)
                ->findOrFail($customerId);
        }

        $now = now();
        $orderNumber = $this->nextOrderNumber($tenantId, $branch->code);

        $order = Order::query()->create([
            'tenant_id' => $tenantId,
            'branch_id' => $branch->id,
            'customer_id' => $customerId,
            'cashier_id' => $cashierId,
            'order_number' => $orderNumber,
            'order_type' => $orderType,
            'source' => $source,
            'status' => 'pending_payment',
            'subtotal' => 0,
            'discount' => max(0, round($discount, 2)),
            'tax' => 0,
            'total' => 0,
            'ordered_at' => $now,
        ]);

        $subtotal = 0.0;

        foreach ($cartItems as $row) {
            $product = Product::query()
                ->with(['productBranches', 'variants', 'addons'])
                ->where('tenant_id', $tenantId)
                ->findOrFail($row['product_id']);

            if (! $product->isAvailableAtBranch($branch->id)) {
                throw new InvalidArgumentException("Produk {$product->name} tidak tersedia di cabang ini.");
            }

            $qty = max(1, (int) $row['quantity']);
            $variant = null;
            $unitPrice = $product->priceForBranch($branch->id);
            $snapshotName = $product->name;

            if (! empty($row['variant_id'])) {
                $variant = ProductVariant::query()
                    ->where('product_id', $product->id)
                    ->findOrFail($row['variant_id']);
                $unitPrice = (float) $variant->price;
                $snapshotName .= ' '.$variant->name;
            }

            $addonTotalPerUnit = 0.0;
            $selectedAddons = [];
            foreach ($row['addon_ids'] ?? [] as $addonId) {
                $addon = ProductAddon::query()
                    ->where('product_id', $product->id)
                    ->where('is_active', true)
                    ->findOrFail($addonId);
                $addonTotalPerUnit += (float) $addon->additional_price;
                $selectedAddons[] = $addon;
            }

            $effectiveUnitPrice = round($unitPrice + $addonTotalPerUnit, 2);
            $lineSubtotal = round($effectiveUnitPrice * $qty, 2);
            $subtotal += $lineSubtotal;

            $orderItem = OrderItem::query()->create([
                'order_id' => $order->id,
                'product_id' => $product->id,
                'variant_id' => $variant?->id,
                'product_name' => $snapshotName,
                'quantity' => $qty,
                'unit_price' => $effectiveUnitPrice,
                'subtotal' => $lineSubtotal,
                'unit_cost' => 0,
                'total_cost' => 0,
            ]);

            foreach ($selectedAddons as $addon) {
                OrderItemAddon::query()->create([
                    'order_item_id' => $orderItem->id,
                    'addon_id' => $addon->id,
                    'addon_name' => $addon->name,
                    'price' => (float) $addon->additional_price,
                    'quantity' => $qty,
                ]);
            }
        }

        $netAfterDiscount = max(0.0, $subtotal - (float) $order->discount);
        $taxAmount = round($netAfterDiscount * $taxRate, 2);
        $total = round($netAfterDiscount + $taxAmount, 2);

        $order->update([
            'subtotal' => round($subtotal, 2),
            'tax' => $taxAmount,
            'total' => $total,
        ]);

        return $order;
    }

    private function postFulfillmentEffects(Order $order, ?int $cashierId): void
    {
        $total = (float) $order->total;
        $totalCogs = $this->inventoryService->deductForOrder($order->fresh('items.product'));
        $txDate = now()->toDateString();

        if ($total > 0) {
            $revenueAcc = $this->accountingService->accountByCode($order->tenant_id, '4001');
            $salesLines = [];
            foreach ($order->fresh('payments')->payments->where('status', 'paid') as $payment) {
                $debitCode = $payment->payment_method === 'cash' ? '1001' : '1002';
                $debitAcc = $this->accountingService->accountByCode($order->tenant_id, $debitCode);
                $salesLines[] = [
                    'account_id' => $debitAcc->id,
                    'debit' => (float) $payment->amount,
                    'credit' => 0,
                ];
            }
            $salesLines[] = [
                'account_id' => $revenueAcc->id,
                'debit' => 0,
                'credit' => $total,
            ];

            $this->accountingService->postJournal(
                tenantId: $order->tenant_id,
                branchId: $order->branch_id,
                createdBy: $cashierId,
                transactionType: 'sales',
                transactionDate: $txDate,
                description: 'Penjualan '.$order->order_number,
                lines: $salesLines,
                sourceType: Order::class,
                sourceId: $order->id,
                idempotencyKey: 'order-sales-'.$order->id,
            );
        }

        if ($totalCogs > 0) {
            $cogsAcc = $this->accountingService->accountByCode($order->tenant_id, '5001');
            $invAcc = $this->accountingService->accountByCode($order->tenant_id, '1101');

            $this->accountingService->postJournal(
                tenantId: $order->tenant_id,
                branchId: $order->branch_id,
                createdBy: $cashierId,
                transactionType: 'cogs',
                transactionDate: $txDate,
                description: 'HPP Penjualan '.$order->order_number,
                lines: [
                    ['account_id' => $cogsAcc->id, 'debit' => round($totalCogs, 2), 'credit' => 0],
                    ['account_id' => $invAcc->id, 'debit' => 0, 'credit' => round($totalCogs, 2)],
                ],
                sourceType: Order::class,
                sourceId: $order->id,
                idempotencyKey: 'order-cogs-'.$order->id,
            );
        }
    }

    private function nextOrderNumber(int $tenantId, string $branchCode): string
    {
        $datePrefix = now()->format('Ymd');
        $prefix = strtoupper($branchCode).'-'.$datePrefix.'-';
        $count = Order::query()
            ->where('tenant_id', $tenantId)
            ->where('order_number', 'like', $prefix.'%')
            ->count() + 1;

        return $prefix.sprintf('%04d', $count);
    }
}
