<?php

namespace App\Livewire\Pages;

use App\Models\Category;
use App\Models\Customer;
use App\Models\DiningTable;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Payment;
use App\Models\Product;
use App\Services\PosOrderService;
use App\Services\QrisService;
use App\Services\SubscriptionGuardService;
use App\Services\TenantContextService;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Throwable;

#[Layout('layouts::app')]
#[Title('Kasir POS — Raya POS')]
class PosTerminal extends Component
{
    use \App\Livewire\Concerns\FlashesErrorToast;

    public string $search = '';

    public ?int $selectedCategoryId = null;

    /** @var array<string, array{key: string, product_id: int, variant_id: int|null, name: string, unit_price: float, quantity: int, addon_ids: array<int, int>, addon_names: array<int, string>}> */
    public array $cart = [];

    public ?int $customerId = null;

    public ?int $diningTableId = null;

    public string $openBillName = '';

    public ?int $targetOpenBillId = null;

    public string $orderType = 'dine_in';

    public string $orderNotes = '';

    public float|string|null $discount = 0;

    // Product option modal
    public bool $showOptionModal = false;

    public ?int $modalProductId = null;

    public ?int $modalVariantId = null;

    /** @var array<int, int> */
    public array $modalAddonIds = [];

    // Payment / Split payment
    public string $primaryMethod = 'cash';

    public float|string|null $cashTendered = 0;

    public bool $useSplitPayment = false;

    public string $splitMethod = 'qris';

    public float|string|null $splitAmount = 0;

    public string $paymentReference = '';

    // Quick customer modal
    public bool $showCustomerModal = false;

    public string $newCustomerName = '';

    public string $newCustomerPhone = '';

    public bool $newCustomerIsMember = true;

    // Receipt modal
    public ?int $completedOrderId = null;

    public ?string $errorMessage = null;

    public function selectProduct(int $productId, TenantContextService $ctx): void
    {
        $this->errorMessage = null;
        $tenantId = $ctx->tenantId();
        $branchId = $ctx->branchId();
        if (! $tenantId || ! $branchId) {
            return;
        }

        $product = Product::query()
            ->with(['variants', 'addons' => fn ($q) => $q->where('is_active', true), 'productBranches'])
            ->where('tenant_id', $tenantId)
            ->findOrFail($productId);

        if (! $product->isAvailableAtBranch($branchId)) {
            $this->errorMessage = "Produk {$product->name} tidak tersedia di cabang aktif.";

            return;
        }

        if ($product->variants->isNotEmpty() || $product->addons->isNotEmpty()) {
            $this->modalProductId = $product->id;
            $this->modalVariantId = $product->variants->first()?->id;
            $this->modalAddonIds = [];
            $this->showOptionModal = true;

            return;
        }

        $this->addToCart($product, null, [], $branchId);
    }

    public function confirmProductOptions(TenantContextService $ctx): void
    {
        if (! $this->modalProductId) {
            return;
        }
        $tenantId = $ctx->tenantId();
        $branchId = $ctx->branchId();
        if (! $tenantId || ! $branchId) {
            return;
        }

        $product = Product::query()
            ->with(['variants', 'addons' => fn ($q) => $q->where('is_active', true), 'productBranches'])
            ->where('tenant_id', $tenantId)
            ->findOrFail($this->modalProductId);

        $this->addToCart($product, $this->modalVariantId, $this->modalAddonIds, $branchId);
        $this->showOptionModal = false;
        $this->modalProductId = null;
        $this->modalVariantId = null;
        $this->modalAddonIds = [];
    }

    /**
     * @param  array<int, int>  $addonIds
     */
    private function addToCart(Product $product, ?int $variantId, array $addonIds, int $branchId): void
    {
        $variant = $variantId ? $product->variants->firstWhere('id', $variantId) : null;
        $basePrice = $variant ? (float) $variant->price : $product->priceForBranch($branchId);
        $displayName = $product->name.($variant ? ' — '.$variant->name : '');

        $sortedAddons = collect($addonIds)->map(fn ($id): int => (int) $id)->sort()->values()->all();
        $addonModels = $product->addons->whereIn('id', $sortedAddons);
        $addonPrice = (float) $addonModels->sum('additional_price');
        $addonNames = $addonModels->pluck('name')->values()->all();

        $key = $product->id.'-'.($variantId ?? 0).'-'.implode(',', $sortedAddons);

        if (isset($this->cart[$key])) {
            $this->cart[$key]['quantity']++;
        } else {
            $this->cart[$key] = [
                'key' => $key,
                'product_id' => $product->id,
                'variant_id' => $variant?->id,
                'name' => $displayName,
                'unit_price' => round($basePrice + $addonPrice, 2),
                'quantity' => 1,
                'addon_ids' => $sortedAddons,
                'addon_names' => $addonNames,
            ];
        }
    }

    public function incrementItem(string $key): void
    {
        if (isset($this->cart[$key])) {
            $this->cart[$key]['quantity']++;
        }
    }

    public function decrementItem(string $key): void
    {
        if (! isset($this->cart[$key])) {
            return;
        }
        if ($this->cart[$key]['quantity'] <= 1) {
            unset($this->cart[$key]);
        } else {
            $this->cart[$key]['quantity']--;
        }
    }

    public function clearCart(): void
    {
        $this->cart = [];
        $this->discount = 0;
        $this->cashTendered = 0;
        $this->splitAmount = 0;
        $this->useSplitPayment = false;
        $this->errorMessage = null;
    }

    public function createCustomer(TenantContextService $ctx): void
    {
        $tenantId = $ctx->tenantId();
        if (! $tenantId) {
            return;
        }

        $this->validate([
            'newCustomerName' => ['required', 'string', 'max:120'],
            'newCustomerPhone' => ['nullable', 'string', 'max:30'],
        ]);

        $count = Customer::query()->where('tenant_id', $tenantId)->count() + 1;
        $customer = Customer::query()->create([
            'tenant_id' => $tenantId,
            'customer_number' => sprintf('C-%05d', $count),
            'name' => $this->newCustomerName,
            'phone' => $this->newCustomerPhone ?: null,
            'is_member' => $this->newCustomerIsMember,
            'membership_status' => $this->newCustomerIsMember ? 'active' : 'non_member',
            'registered_at' => $this->newCustomerIsMember ? now() : null,
        ]);

        $this->customerId = $customer->id;
        $this->newCustomerName = '';
        $this->newCustomerPhone = '';
        $this->showCustomerModal = false;
    }

    public function submitCheckout(TenantContextService $ctx, PosOrderService $posService): void
    {
        $this->errorMessage = null;
        $tenantId = $ctx->tenantId();
        $branchId = $ctx->branchId();
        $userId = $ctx->user()?->id;

        if (! $tenantId || ! $branchId || ! $userId) {
            $this->errorMessage = 'Konteks tenant atau cabang tidak valid.';

            return;
        }

        if (empty($this->cart)) {
            $this->errorMessage = 'Tambahkan minimal 1 menu ke keranjang.';

            return;
        }

        $discountValue = max(0.0, (float) ($this->discount ?: 0));
        $cashTenderedValue = max(0.0, (float) ($this->cashTendered ?: 0));
        $splitAmountValue = max(0.0, (float) ($this->splitAmount ?: 0));

        $taxRate = (float) ($ctx->tenantSetting('tax_rate', '11')) / 100;
        $subtotal = collect($this->cart)->sum(fn (array $item): float => $item['unit_price'] * $item['quantity']);
        $net = max(0.0, $subtotal - $discountValue);
        $tax = round($net * $taxRate, 2);
        $grandTotal = round($net + $tax, 2);

        $payments = [];
        if ($this->useSplitPayment && $splitAmountValue > 0 && $splitAmountValue < $grandTotal) {
            $primaryAmount = round($grandTotal - $splitAmountValue, 2);
            $payments[] = [
                'method' => $this->primaryMethod,
                'amount' => $primaryAmount,
                'reference' => $this->primaryMethod !== 'cash' ? $this->paymentReference : null,
            ];
            $payments[] = [
                'method' => $this->splitMethod,
                'amount' => round($splitAmountValue, 2),
                'reference' => $this->paymentReference ?: 'SPLIT',
            ];
        } else {
            if ($this->primaryMethod === 'cash' && $cashTenderedValue > 0 && $cashTenderedValue < $grandTotal) {
                $this->errorMessage = 'Nominal tunai diterima kurang dari total tagihan.';

                return;
            }
            $payments[] = [
                'method' => $this->primaryMethod,
                'amount' => $grandTotal,
                'reference' => $this->primaryMethod !== 'cash' ? $this->paymentReference : null,
            ];
        }

        try {
            $order = $posService->checkout(
                tenantId: $tenantId,
                branchId: $branchId,
                cashierId: $userId,
                customerId: $this->customerId,
                orderType: $this->orderType,
                cartItems: array_values($this->cart),
                payments: $payments,
                discount: $discountValue,
                taxRate: $taxRate,
            );

            $checkoutUpdates = [];
            if ($this->diningTableId) {
                $checkoutUpdates['dining_table_id'] = $this->diningTableId;
            }
            if (! $this->customerId && trim($this->openBillName) !== '') {
                $checkoutUpdates['guest_name'] = trim($this->openBillName);
            }
            if (trim($this->orderNotes) !== '') {
                $checkoutUpdates['notes'] = trim($this->orderNotes);
            }
            if ($checkoutUpdates !== []) {
                $order->update($checkoutUpdates);
            }

            $this->orderNotes = '';
            $this->openBillName = '';
            $this->diningTableId = null;
            $this->completedOrderId = $order->id;
            $this->dispatch('toast', icon: 'success', message: "Order {$order->order_number} berhasil dibayar.");
            $this->clearCart();
        } catch (Throwable $e) {
            $this->errorMessage = $e->getMessage();
        }
    }

    public function updatedTargetOpenBillId(?int $value): void
    {
        if (! $value) {
            return;
        }

        $this->selectOpenBill($value);
    }

    public function selectOpenBill(int $orderId): void
    {
        $ctx = app(TenantContextService::class);
        $order = Order::query()
            ->where('tenant_id', $ctx->tenantId())
            ->where('branch_id', $ctx->branchId())
            ->where('status', 'pending_payment')
            ->find($orderId);

        if (! $order) {
            $this->targetOpenBillId = null;

            return;
        }

        $this->targetOpenBillId = $order->id;
        $this->customerId = $order->customer_id;
        $this->openBillName = $order->customer_id ? '' : ($order->guest_name ?? '');
        $this->diningTableId = $order->dining_table_id;
        $this->orderType = $order->order_type ?: $this->orderType;
    }

    public function clearTargetOpenBill(): void
    {
        $this->targetOpenBillId = null;
        $this->openBillName = '';
        $this->customerId = null;
        $this->diningTableId = null;
    }

    public function saveOpenBill(TenantContextService $ctx, PosOrderService $posService): void
    {
        $this->errorMessage = null;
        $tenantId = $ctx->tenantId();
        $branchId = $ctx->branchId();
        $userId = $ctx->user()?->id;

        if (! $tenantId || ! $branchId || ! $userId) {
            $this->errorMessage = 'Konteks tenant atau cabang tidak valid.';

            return;
        }

        if (empty($this->cart)) {
            $this->errorMessage = 'Tambahkan minimal 1 menu ke keranjang.';

            return;
        }

        $customerId = $this->customerId;
        $billName = trim($this->openBillName);

        if (! $this->targetOpenBillId && ! $customerId && $billName === '') {
            $this->errorMessage = 'Pilih pelanggan atau masukkan nama untuk Open Bill (contoh: Angga).';

            return;
        }

        $discountValue = max(0.0, (float) ($this->discount ?: 0));
        $taxRate = (float) ($ctx->tenantSetting('tax_rate', '11')) / 100;

        try {
            $existingOpenBill = $this->targetOpenBillId
                ? Order::query()
                    ->where('tenant_id', $tenantId)
                    ->where('branch_id', $branchId)
                    ->where('status', 'pending_payment')
                    ->find($this->targetOpenBillId)
                : Order::query()
                    ->where('tenant_id', $tenantId)
                    ->where('branch_id', $branchId)
                    ->where('status', 'pending_payment')
                    ->where('dining_table_id', $this->diningTableId)
                    ->when($customerId, fn ($q) => $q->where('customer_id', $customerId))
                    ->when(! $customerId, fn ($q) => $q->whereNull('customer_id')->whereRaw('LOWER(guest_name) = ?', [mb_strtolower($billName)]))
                    ->latest('id')
                    ->first();

            if ($existingOpenBill) {
                $addedSubtotal = 0.0;
                foreach ($this->cart as $item) {
                    $qty = (int) $item['quantity'];
                    $unitPrice = (float) $item['unit_price'];
                    $lineTotal = round($unitPrice * $qty, 2);
                    $addedSubtotal += $lineTotal;

                    OrderItem::query()->create([
                        'order_id' => $existingOpenBill->id,
                        'product_id' => $item['product_id'],
                        'product_variant_id' => $item['variant_id'] ?? null,
                        'product_name' => $item['name'],
                        'quantity' => $qty,
                        'unit_price' => $unitPrice,
                        'subtotal' => $lineTotal,
                    ]);
                }

                $newSubtotal = round((float) $existingOpenBill->subtotal + $addedSubtotal, 2);
                $newDiscount = round((float) $existingOpenBill->discount + $discountValue, 2);
                $net = max(0.0, $newSubtotal - $newDiscount);
                $newTax = round($net * $taxRate, 2);
                $newTotal = round($net + $newTax, 2);

                $updates = [
                    'subtotal' => $newSubtotal,
                    'discount' => $newDiscount,
                    'tax' => $newTax,
                    'total' => $newTotal,
                ];
                if (trim($this->orderNotes) !== '') {
                    $updates['notes'] = trim(($existingOpenBill->notes ? $existingOpenBill->notes.' | ' : '').trim($this->orderNotes));
                }
                $existingOpenBill->update($updates);

                Payment::query()
                    ->where('order_id', $existingOpenBill->id)
                    ->where('status', 'pending')
                    ->update(['amount' => $newTotal]);

                $customerLabel = $existingOpenBill->customer?->name ?? $existingOpenBill->guest_name ?? ($billName ?: 'Pelanggan');
                $this->openBillName = '';
                $this->targetOpenBillId = null;
                $this->orderNotes = '';
                $this->diningTableId = null;
                $this->clearCart();
                $this->dispatch('toast', icon: 'success', message: "Item digabungkan ke Open Bill {$existingOpenBill->order_number} ({$customerLabel}).");

                return;
            }

            $order = $posService->saveOpenBill(
                tenantId: $tenantId,
                branchId: $branchId,
                cashierId: $userId,
                customerId: $customerId,
                orderType: $this->orderType,
                cartItems: array_values($this->cart),
                discount: $discountValue,
                taxRate: $taxRate,
            );

            $orderUpdates = [];
            if ($this->diningTableId) {
                $orderUpdates['dining_table_id'] = $this->diningTableId;
            }
            if (! $customerId && $billName !== '') {
                $orderUpdates['guest_name'] = $billName;
            }
            if (trim($this->orderNotes) !== '') {
                $orderUpdates['notes'] = trim($this->orderNotes);
            }
            if ($orderUpdates !== []) {
                $order->update($orderUpdates);
            }

            $customerLabel = $order->customer?->name ?? $order->guest_name ?? ($billName ?: 'Pelanggan');
            $this->openBillName = '';
            $this->targetOpenBillId = null;
            $this->orderNotes = '';
            $this->diningTableId = null;
            $this->clearCart();
            $this->dispatch('toast', icon: 'success', message: "Open Bill {$order->order_number} atas nama {$customerLabel} berhasil disimpan.");
        } catch (Throwable $e) {
            $this->errorMessage = $e->getMessage();
        }
    }

    public function closeReceipt(): void
    {
        $this->completedOrderId = null;
    }

    public function render(TenantContextService $ctx, SubscriptionGuardService $subscriptionGuard, QrisService $qrisService)
    {
        $tenant = $ctx->tenant();
        $tenantId = $tenant?->id;
        $branch = $ctx->branch();
        $branchId = $branch?->id;
        $taxPercent = (float) ($ctx->tenantSetting('tax_rate', '11'));
        $loyaltyEnabled = $subscriptionGuard->hasFeature($tenant, 'loyalty_module', false);
        $qrisData = $qrisService->resolveForBranch($tenant, $branch);

        $categories = Category::query()
            ->where('tenant_id', $tenantId)
            ->where('is_active', true)
            ->orderBy('name')
            ->get();

        $products = Product::query()
            ->with(['category', 'variants', 'addons' => fn ($q) => $q->where('is_active', true), 'productBranches'])
            ->where('tenant_id', $tenantId)
            ->where('is_active', true)
            ->when($this->selectedCategoryId, fn ($q) => $q->where('category_id', $this->selectedCategoryId))
            ->when($this->search !== '', fn ($q) => $q->where(function ($sub): void {
                $sub->where('name', 'like', '%'.$this->search.'%')
                    ->orWhere('sku', 'like', '%'.$this->search.'%');
            }))
            ->orderBy('name')
            ->get()
            ->filter(fn (Product $p): bool => $branchId ? $p->isAvailableAtBranch($branchId) : true);

        $customers = Customer::query()
            ->where('tenant_id', $tenantId)
            ->orderByDesc('is_member')
            ->orderBy('name')
            ->get();

        $selectedCustomer = $this->customerId ? $customers->firstWhere('id', $this->customerId) : null;
        $modalProduct = $this->modalProductId ? Product::query()->with(['variants', 'addons' => fn ($q) => $q->where('is_active', true)])->find($this->modalProductId) : null;
        $completedOrder = $this->completedOrderId ? Order::query()->with(['items.addons', 'payments', 'customer', 'branch', 'cashier', 'loyaltyTransactions'])->find($this->completedOrderId) : null;

        $discountValue = max(0.0, (float) ($this->discount ?: 0));
        $subtotal = collect($this->cart)->sum(fn (array $item): float => $item['unit_price'] * $item['quantity']);
        $net = max(0.0, $subtotal - $discountValue);
        $tax = round($net * ($taxPercent / 100), 2);
        $grandTotal = round($net + $tax, 2);

        $activeOpenBills = ($tenantId && $branchId)
            ? Order::query()
                ->with(['customer', 'diningTable'])
                ->where('tenant_id', $tenantId)
                ->where('branch_id', $branchId)
                ->where('status', 'pending_payment')
                ->latest('id')
                ->limit(50)
                ->get()
            : collect();

        $selectedOpenBill = $this->targetOpenBillId
            ? $activeOpenBills->firstWhere('id', $this->targetOpenBillId)
            : null;

        $typedName = mb_strtolower(trim($this->openBillName));
        $matchingOpenBills = (! $selectedOpenBill && ! $this->customerId && $typedName !== '')
            ? $activeOpenBills->filter(function (Order $ob) use ($typedName): bool {
                $name = mb_strtolower($ob->customer?->name ?? $ob->guest_name ?? '');

                return $name !== '' && str_contains($name, $typedName);
            })->values()
            : collect();

        return view('livewire.pages.pos-terminal', [
            'categories' => $categories,
            'products' => $products,
            'customers' => $customers,
            'diningTables' => DiningTable::query()->where('tenant_id', $tenantId)->where('branch_id', $branchId)->where('is_active', true)->orderBy('name')->get(),
            'selectedCustomer' => $selectedCustomer,
            'activeOpenBills' => $activeOpenBills,
            'selectedOpenBill' => $selectedOpenBill,
            'matchingOpenBills' => $matchingOpenBills,
            'branchId' => $branchId,
            'modalProduct' => $modalProduct,
            'completedOrder' => $completedOrder,
            'subtotal' => $subtotal,
            'taxPercent' => $taxPercent,
            'tax' => $tax,
            'grandTotal' => $grandTotal,
            'loyaltyEnabled' => $loyaltyEnabled,
            'qrisData' => $qrisData,
        ]);
    }
}
