<?php

namespace App\Livewire\Pages;

use App\Models\Branch;
use App\Models\Category;
use App\Models\Customer;
use App\Models\Order;
use App\Models\Product;
use App\Models\Tenant;
use App\Services\PosOrderService;
use App\Services\QrisService;
use App\Services\SubscriptionGuardService;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Throwable;

#[Layout('layouts::guest')]
class BranchStorefront extends Component
{
    public int $tenantId;

    public int $branchId;

    public string $search = '';

    public ?int $selectedCategoryId = null;

    /** @var array<string, array{key: string, product_id: int, variant_id: int|null, name: string, unit_price: float, quantity: int, addon_ids: array<int, int>, addon_names: array<int, string>}> */
    public array $cart = [];

    // Option modal
    public bool $showOptionModal = false;

    public ?int $modalProductId = null;

    public ?int $modalVariantId = null;

    /** @var array<int, int> */
    public array $modalAddonIds = [];

    // Customer Checkout Form
    public string $memberMode = 'non_member';

    public string $memberLookup = '';

    public string $customerName = '';

    public string $customerPhone = '';

    public string $customerEmail = '';

    public string $orderType = 'take_away';

    public string $orderNotes = '';

    public string $paymentMethod = 'qris';

    public ?int $completedOrderId = null;

    public bool $showTrackModal = false;

    public string $trackOrderNumber = '';

    public ?string $errorMessage = null;

    public function mount(string $tenantSlug, string $branchCode): void
    {
        $tenant = Tenant::query()
            ->where('slug', $tenantSlug)
            ->where('status', 'active')
            ->firstOrFail();

        $branch = Branch::query()
            ->where('tenant_id', $tenant->id)
            ->whereRaw('LOWER(code) = ?', [strtolower($branchCode)])
            ->where('is_active', true)
            ->firstOrFail();

        $this->tenantId = $tenant->id;
        $this->branchId = $branch->id;
    }

    public function selectProduct(int $productId): void
    {
        $this->errorMessage = null;
        $product = Product::query()
            ->with(['variants', 'addons' => fn ($q) => $q->where('is_active', true), 'productBranches'])
            ->where('tenant_id', $this->tenantId)
            ->where('is_active', true)
            ->findOrFail($productId);

        if (! $product->isAvailableAtBranch($this->branchId)) {
            $this->errorMessage = "Maaf, menu {$product->name} sedang habis di cabang ini.";

            return;
        }

        if ($product->variants->isNotEmpty() || $product->addons->isNotEmpty()) {
            $this->modalProductId = $product->id;
            $this->modalVariantId = $product->variants->first()?->id;
            $this->modalAddonIds = [];
            $this->showOptionModal = true;

            return;
        }

        $this->addToCart($product, null, []);
    }

    public function confirmProductOptions(): void
    {
        if (! $this->modalProductId) {
            return;
        }

        $product = Product::query()
            ->with(['variants', 'addons' => fn ($q) => $q->where('is_active', true), 'productBranches'])
            ->where('tenant_id', $this->tenantId)
            ->findOrFail($this->modalProductId);

        $this->addToCart($product, $this->modalVariantId, $this->modalAddonIds);
        $this->showOptionModal = false;
        $this->modalProductId = null;
        $this->modalVariantId = null;
        $this->modalAddonIds = [];
    }

    /**
     * @param  array<int, int>  $addonIds
     */
    private function addToCart(Product $product, ?int $variantId, array $addonIds): void
    {
        $variant = $variantId ? $product->variants->firstWhere('id', $variantId) : null;
        $basePrice = $variant ? (float) $variant->price : $product->priceForBranch($this->branchId);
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

    public function submitOrder(PosOrderService $posService, SubscriptionGuardService $subscriptionGuard): void
    {
        $this->errorMessage = null;

        $tenant = Tenant::query()->findOrFail($this->tenantId);
        $subEval = $subscriptionGuard->evaluate($tenant);
        if (! $subEval['allowed']) {
            $this->errorMessage = 'Layanan pemesanan online cabang sedang ditutup karena masa langganan outlet berakhir.';

            return;
        }

        if (empty($this->cart)) {
            $this->errorMessage = 'Pilih minimal 1 menu terlebih dahulu.';

            return;
        }

        $this->validate([
            'orderType' => ['required', 'in:take_away,dine_in,delivery'],
            'paymentMethod' => ['required', 'in:qris,cash'],
        ]);

        if ($this->memberMode === 'existing_member') {
            $this->validate([
                'memberLookup' => ['required', 'string', 'max:140'],
            ]);
            $customer = $this->findExistingMember();
            if (! $customer) {
                $this->errorMessage = 'Member aktif tidak ditemukan. Periksa kembali Kode Member, No. HP, atau Email Anda.';

                return;
            }
        } else {
            $this->validate([
                'customerName' => ['required', 'string', 'max:140'],
                'customerPhone' => ['nullable', 'string', 'max:30'],
                'customerEmail' => ['nullable', 'email', 'max:140'],
            ]);
            $customer = null;
        }

        $taxRate = (float) ($tenant->setting('tax_rate', '11')) / 100;

        $subtotal = collect($this->cart)->sum(fn (array $item): float => $item['unit_price'] * $item['quantity']);
        $tax = round($subtotal * $taxRate, 2);
        $grandTotal = round($subtotal + $tax, 2);

        try {
            if ($this->memberMode === 'new_member') {
                $wantsMember = $subscriptionGuard->hasFeature($tenant, 'loyalty_module', false);
                $phone = trim($this->customerPhone);
                $customer = $phone !== ''
                    ? Customer::query()
                        ->where('tenant_id', $this->tenantId)
                        ->where('phone', $phone)
                        ->first()
                    : null;

                if (! $customer) {
                    $count = Customer::query()->where('tenant_id', $this->tenantId)->count() + 1;
                    $customer = Customer::query()->create([
                        'tenant_id' => $this->tenantId,
                        'customer_number' => sprintf('C-%05d', $count),
                        'name' => $this->customerName,
                        'phone' => $phone !== '' ? $phone : null,
                        'email' => $this->customerEmail ?: null,
                        'is_member' => $wantsMember,
                        'membership_status' => $wantsMember ? 'active' : 'non_member',
                        'registered_at' => $wantsMember ? now() : null,
                    ]);
                } elseif ($wantsMember && ! $customer->is_member) {
                    $customer->update([
                        'is_member' => true,
                        'membership_status' => 'active',
                        'registered_at' => $customer->registered_at ?? now(),
                    ]);
                }
            }

            $order = $posService->placeStorefrontOrder(
                tenantId: $this->tenantId,
                branchId: $this->branchId,
                customerId: $this->memberMode === 'non_member' ? null : $customer?->id,
                orderType: $this->orderType,
                cartItems: array_values($this->cart),
                paymentMethod: $this->paymentMethod,
                taxRate: $taxRate,
                reference: $this->paymentMethod === 'cash' ? 'BAYAR-DI-KASIR' : 'ONLINE-'.strtoupper(substr(md5((string) microtime(true)), 0, 6)),
            );

            $orderUpdates = [];
            if ($this->memberMode === 'non_member' && trim($this->customerName) !== '') {
                $orderUpdates['guest_name'] = trim($this->customerName);
            }
            if (trim($this->orderNotes) !== '') {
                $orderUpdates['notes'] = trim($this->orderNotes);
            }
            if ($orderUpdates !== []) {
                $order->update($orderUpdates);
            }

            $this->orderNotes = '';
            $this->completedOrderId = $order->id;
            $this->cart = [];
        } catch (Throwable $e) {
            $this->errorMessage = $e->getMessage();
        }
    }

    public function closeConfirmation(): void
    {
        $this->completedOrderId = null;
    }

    private function findExistingMember(): ?Customer
    {
        $term = trim($this->memberLookup);
        if ($term === '') {
            return null;
        }

        $lower = strtolower($term);

        return Customer::query()
            ->where('tenant_id', $this->tenantId)
            ->where('is_member', true)
            ->where('membership_status', 'active')
            ->where(function ($q) use ($term, $lower): void {
                $q->whereRaw('LOWER(customer_number) = ?', [$lower])
                    ->orWhere('phone', $term)
                    ->orWhereRaw('LOWER(email) = ?', [$lower]);
            })
            ->first();
    }

    public function render(SubscriptionGuardService $subscriptionGuard, QrisService $qrisService)
    {
        $tenant = Tenant::query()->findOrFail($this->tenantId);
        $branch = Branch::query()->findOrFail($this->branchId);
        $subEval = $subscriptionGuard->evaluate($tenant);
        $qrisData = $qrisService->resolveForBranch($tenant, $branch);
        $siblingBranches = Branch::query()->with('domains')->where('tenant_id', $tenant->id)->where('is_active', true)->orderBy('name')->get();

        $categories = Category::query()->where('tenant_id', $tenant->id)->where('is_active', true)->orderBy('name')->get();
        $products = Product::query()
            ->with(['category', 'variants', 'addons' => fn ($q) => $q->where('is_active', true), 'productBranches'])
            ->where('tenant_id', $tenant->id)
            ->where('is_active', true)
            ->when($this->selectedCategoryId, fn ($q) => $q->where('category_id', $this->selectedCategoryId))
            ->when($this->search !== '', fn ($q) => $q->where('name', 'like', '%'.$this->search.'%'))
            ->orderBy('name')
            ->get()
            ->filter(fn (Product $p): bool => $p->isAvailableAtBranch($branch->id));

        $taxPercent = (float) ($tenant->setting('tax_rate', '11'));
        $subtotal = collect($this->cart)->sum(fn (array $item): float => $item['unit_price'] * $item['quantity']);
        $tax = round($subtotal * ($taxPercent / 100), 2);
        $grandTotal = round($subtotal + $tax, 2);

        $modalProduct = $this->modalProductId ? Product::query()->with(['variants', 'addons' => fn ($q) => $q->where('is_active', true)])->find($this->modalProductId) : null;
        $completedOrder = $this->completedOrderId ? Order::query()->with(['items.addons', 'payments', 'customer', 'branch', 'loyaltyTransactions'])->find($this->completedOrderId) : null;
        $trackedOrder = trim($this->trackOrderNumber) !== ''
            ? Order::query()->with(['items', 'payments'])->where('tenant_id', $this->tenantId)->where('branch_id', $this->branchId)->where('order_number', strtoupper(trim($this->trackOrderNumber)))->first()
            : null;

        return view('livewire.pages.branch-storefront', [
            'tenant' => $tenant,
            'branch' => $branch,
            'siblingBranches' => $siblingBranches,
            'categories' => $categories,
            'products' => $products,
            'taxPercent' => $taxPercent,
            'subtotal' => $subtotal,
            'tax' => $tax,
            'grandTotal' => $grandTotal,
            'modalProduct' => $modalProduct,
            'completedOrder' => $completedOrder,
            'trackedOrder' => $trackedOrder,
            'matchedMember' => $this->memberMode === 'existing_member' ? $this->findExistingMember() : null,
            'isStoreAvailable' => $subEval['allowed'],
            'loyaltyEnabled' => $subscriptionGuard->hasFeature($tenant, 'loyalty_module', false),
            'qrisData' => $qrisData,
        ])->title($tenant->name.' — '.$branch->name.' | Pesan Online');
    }
}
