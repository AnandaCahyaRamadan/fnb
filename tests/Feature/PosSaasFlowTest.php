<?php

namespace Tests\Feature;

use App\Livewire\Auth\Login;
use App\Livewire\Pages\AccountingManager;
use App\Livewire\Pages\BranchStorefront;
use App\Livewire\Pages\CustomerLoyalty;
use App\Livewire\Pages\OrdersIndex;
use App\Livewire\Pages\PosTerminal;
use App\Livewire\Pages\SaasAdminDashboard;
use App\Livewire\Pages\SettingsManager;
use App\Livewire\Pages\SubscriptionManager;
use App\Models\Branch;
use App\Models\Customer;
use App\Models\Domain;
use App\Models\FinancialTransaction;
use App\Models\Ingredient;
use App\Models\LoyaltyProgram;
use App\Models\Order;
use App\Models\Permission;
use App\Models\Plan;
use App\Models\PlanFeature;
use App\Models\Product;
use App\Models\ProductAddon;
use App\Models\ProductBranch;
use App\Models\ProductRecipe;
use App\Models\ProductVariant;
use App\Models\PurchaseOrder;
use App\Models\PurchaseOrderItem;
use App\Models\Reward;
use App\Models\Role;
use App\Models\Stock;
use App\Models\StockTransfer;
use App\Models\StockTransferItem;
use App\Models\Supplier;
use App\Models\TenantUser;
use App\Models\User;
use App\Models\UserRole;
use App\Services\InventoryService;
use App\Services\LoyaltyService;
use App\Services\PosOrderService;
use App\Services\TenantOnboardingService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use InvalidArgumentException;
use Livewire\Livewire;
use RuntimeException;
use Tests\TestCase;

class PosSaasFlowTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        foreach ([
            ['name' => 'pos.access', 'display_name' => 'Akses Kasir POS', 'scope' => 'branch'],
            ['name' => 'catalog.manage', 'display_name' => 'Kelola Katalog & Resep', 'scope' => 'tenant'],
            ['name' => 'inventory.manage', 'display_name' => 'Kelola Stok & Penyesuaian', 'scope' => 'branch'],
            ['name' => 'purchase.manage', 'display_name' => 'Kelola Supplier & Pembelian', 'scope' => 'branch'],
            ['name' => 'customers.manage', 'display_name' => 'Kelola Pelanggan & Member', 'scope' => 'tenant'],
            ['name' => 'loyalty.manage', 'display_name' => 'Kelola Program Loyalty & Reward', 'scope' => 'tenant'],
            ['name' => 'accounting.manage', 'display_name' => 'Kelola Akun & Jurnal Keuangan', 'scope' => 'tenant'],
            ['name' => 'reports.view', 'display_name' => 'Lihat Laporan Bisnis & Keuangan', 'scope' => 'tenant'],
            ['name' => 'users.manage', 'display_name' => 'Kelola Staf, Role & Cabang', 'scope' => 'tenant'],
            ['name' => 'settings.manage', 'display_name' => 'Kelola Pengaturan Bisnis', 'scope' => 'tenant'],
            ['name' => 'subscription.manage', 'display_name' => 'Kelola Paket Langganan SaaS', 'scope' => 'tenant'],
        ] as $perm) {
            Permission::query()->create($perm);
        }

        $starter = Plan::query()->create(['name' => 'Starter', 'price' => 149000, 'billing_cycle' => 'monthly', 'is_active' => true]);
        PlanFeature::query()->create(['plan_id' => $starter->id, 'feature_key' => 'max_branches', 'feature_value' => '1']);
        PlanFeature::query()->create(['plan_id' => $starter->id, 'feature_key' => 'max_users', 'feature_value' => '5']);
        PlanFeature::query()->create(['plan_id' => $starter->id, 'feature_key' => 'loyalty_module', 'feature_value' => 'false']);
        PlanFeature::query()->create(['plan_id' => $starter->id, 'feature_key' => 'accounting_module', 'feature_value' => 'basic']);

        $growth = Plan::query()->create(['name' => 'Growth', 'price' => 349000, 'billing_cycle' => 'monthly', 'is_active' => true]);
        PlanFeature::query()->create(['plan_id' => $growth->id, 'feature_key' => 'max_branches', 'feature_value' => '5']);
        PlanFeature::query()->create(['plan_id' => $growth->id, 'feature_key' => 'max_users', 'feature_value' => '25']);
        PlanFeature::query()->create(['plan_id' => $growth->id, 'feature_key' => 'loyalty_module', 'feature_value' => 'true']);
        PlanFeature::query()->create(['plan_id' => $growth->id, 'feature_key' => 'accounting_module', 'feature_value' => 'full']);
    }

    public function test_guest_routes_and_authenticated_pages_render(): void
    {
        $this->get('/')->assertStatus(200);
        $this->get('/login')->assertStatus(200);
        $this->get('/register')->assertStatus(200);

        $onboarding = app(TenantOnboardingService::class);
        $res = $onboarding->registerTenantOwner(
            ownerName: 'Rina',
            email: 'rina@test.local',
            password: 'password',
            phone: '081234',
            businessName: 'Kopi Uji',
            branchName: 'Cabang Pusat',
            branchCode: 'PST01',
        );

        $this->actingAs($res['user']);

        foreach ([
            '/dashboard',
            '/pos',
            '/orders',
            '/catalog',
            '/customers',
            '/inventory',
            '/purchases',
            '/accounting',
            '/reports',
            '/settings',
            '/subscription',
        ] as $uri) {
            $this->get($uri)->assertStatus(200);
        }
    }

    public function test_moving_average_cost_and_pos_checkout_with_cogs_loyalty_and_journals(): void
    {
        $onboarding = app(TenantOnboardingService::class);
        $inventory = app(InventoryService::class);
        $pos = app(PosOrderService::class);
        $loyalty = app(LoyaltyService::class);

        $growthId = Plan::query()->where('name', 'Growth')->value('id');
        $res = $onboarding->registerTenantOwner(
            ownerName: 'Rina',
            email: 'owner@test.local',
            password: 'password',
            phone: null,
            businessName: 'Kopi Senja',
            branchName: 'Cabang Banyuwangi',
            branchCode: 'BW01',
            planId: $growthId,
        );

        $tenant = $res['tenant'];
        $branch = $res['branch'];
        $user = $res['user'];

        $supplier = Supplier::query()->create(['tenant_id' => $tenant->id, 'name' => 'CV Biji Kopi']);
        $coffee = Ingredient::query()->create(['tenant_id' => $tenant->id, 'name' => 'Biji Kopi', 'sku' => 'ING-KOPI', 'unit' => 'kg']);

        // PO 1: 10 kg @ Rp 10.000
        $po1 = PurchaseOrder::query()->create([
            'tenant_id' => $tenant->id,
            'branch_id' => $branch->id,
            'supplier_id' => $supplier->id,
            'order_number' => 'PO-001',
            'status' => 'draft',
            'payment_status' => 'unpaid',
            'ordered_at' => now(),
        ]);
        PurchaseOrderItem::query()->create(['purchase_order_id' => $po1->id, 'ingredient_id' => $coffee->id, 'quantity' => 10, 'unit_price' => 10000]);
        $inventory->receivePurchaseOrder($po1, $user->id, false);

        // PO 2: 10 kg @ Rp 12.000 => Moving Avg should be Rp 11.000/kg
        $po2 = PurchaseOrder::query()->create([
            'tenant_id' => $tenant->id,
            'branch_id' => $branch->id,
            'supplier_id' => $supplier->id,
            'order_number' => 'PO-002',
            'status' => 'draft',
            'payment_status' => 'unpaid',
            'ordered_at' => now(),
        ]);
        PurchaseOrderItem::query()->create(['purchase_order_id' => $po2->id, 'ingredient_id' => $coffee->id, 'quantity' => 10, 'unit_price' => 12000]);
        $inventory->receivePurchaseOrder($po2, $user->id, true, 'cash');

        $stock = Stock::query()->where('branch_id', $branch->id)->where('ingredient_id', $coffee->id)->firstOrFail();
        $this->assertEquals(20.0, (float) $stock->quantity);
        $this->assertEquals(11000.0, (float) $stock->average_cost);

        // Product + Variant + Addon + Recipe (0.5 kg per portion)
        $product = Product::query()->create([
            'tenant_id' => $tenant->id,
            'name' => 'Espresso Pack',
            'sku' => 'ESP-01',
            'base_price' => 20000,
            'track_stock' => true,
            'is_active' => true,
        ]);
        $variant = ProductVariant::query()->create(['product_id' => $product->id, 'name' => 'Large', 'price' => 25000]);
        $addon = ProductAddon::query()->create(['product_id' => $product->id, 'group_name' => 'Extra', 'name' => 'Extra Shot', 'additional_price' => 5000, 'is_active' => true]);
        ProductRecipe::query()->create(['product_id' => $product->id, 'variant_id' => $variant->id, 'ingredient_id' => $coffee->id, 'quantity' => 0.5]);

        $member = Customer::query()->create([
            'tenant_id' => $tenant->id,
            'customer_number' => 'C-0001',
            'name' => 'Sari',
            'is_member' => true,
            'membership_status' => 'active',
            'registered_at' => now(),
        ]);

        // Checkout: 1 x (25000 + 5000) = 30000, tax 0% -> 30000 split cash 10000 + qris 20000
        $order = $pos->checkout(
            tenantId: $tenant->id,
            branchId: $branch->id,
            cashierId: $user->id,
            customerId: $member->id,
            orderType: 'dine_in',
            cartItems: [
                ['product_id' => $product->id, 'variant_id' => $variant->id, 'quantity' => 1, 'addon_ids' => [$addon->id]],
            ],
            payments: [
                ['method' => 'cash', 'amount' => 10000],
                ['method' => 'qris', 'amount' => 20000],
            ],
            discount: 0,
            taxRate: 0.0,
        );

        $this->assertEquals('completed', $order->status);
        $this->assertEquals(30000.0, (float) $order->total);

        // Stock deducted 0.5 kg -> 19.5 kg remaining, average_cost remains 11000
        $stock->refresh();
        $this->assertEquals(19.5, (float) $stock->quantity);
        $this->assertEquals(11000.0, (float) $stock->average_cost);

        // COGS snapshot: 0.5 * 11000 = 5500
        $orderItem = $order->items->first();
        $this->assertEquals(5500.0, (float) $orderItem->unit_cost);
        $this->assertEquals(5500.0, (float) $orderItem->total_cost);

        // Loyalty: 30000 / 10000 = 3 points
        $this->assertEquals(3, $member->pointsBalance());

        // Redeem reward costing 2 points
        $program = LoyaltyProgram::query()->where('tenant_id', $tenant->id)->firstOrFail();
        $reward = Reward::query()->create(['program_id' => $program->id, 'name' => 'Free Espresso', 'required_amount' => 2, 'is_active' => true]);
        $loyalty->redeemReward($member, $reward);
        $this->assertEquals(1, $member->pointsBalance());

        // Balanced Journals check
        $journals = FinancialTransaction::query()->with('items')->where('tenant_id', $tenant->id)->get();
        $this->assertCount(4, $journals); // PO1, PO2, Order Sales, Order COGS
        foreach ($journals as $j) {
            $this->assertEquals(
                round((float) $j->items->sum('debit'), 2),
                round((float) $j->items->sum('credit'), 2)
            );
        }
    }

    public function test_stock_transfer_and_negative_stock_guards(): void
    {
        $onboarding = app(TenantOnboardingService::class);
        $inventory = app(InventoryService::class);

        $res = $onboarding->registerTenantOwner(
            ownerName: 'Rina',
            email: 'trf@test.local',
            password: 'password',
            phone: null,
            businessName: 'Cafe Transfer',
            branchName: 'Cabang 1',
            branchCode: 'C1',
        );

        $tenant = $res['tenant'];
        $branch1 = $res['branch'];
        $branch2 = Branch::query()->create(['tenant_id' => $tenant->id, 'name' => 'Cabang 2', 'code' => 'C2', 'is_active' => true]);

        $milk = Ingredient::query()->create(['tenant_id' => $tenant->id, 'name' => 'Susu', 'sku' => 'SUSU', 'unit' => 'ml']);
        Stock::query()->create(['branch_id' => $branch1->id, 'ingredient_id' => $milk->id, 'quantity' => 500, 'minimum_stock' => 100, 'average_cost' => 20]);

        $badTransfer = StockTransfer::query()->create([
            'tenant_id' => $tenant->id,
            'from_branch_id' => $branch1->id,
            'to_branch_id' => $branch1->id,
            'transfer_number' => 'TRF-BAD',
            'status' => 'draft',
        ]);
        StockTransferItem::query()->create(['stock_transfer_id' => $badTransfer->id, 'ingredient_id' => $milk->id, 'quantity' => 100]);

        $this->expectException(InvalidArgumentException::class);
        $inventory->completeTransfer($badTransfer);
    }

    public function test_stock_transfer_moves_stock_and_blocks_overdraw(): void
    {
        $onboarding = app(TenantOnboardingService::class);
        $inventory = app(InventoryService::class);

        $res = $onboarding->registerTenantOwner(
            ownerName: 'Rina',
            email: 'trf2@test.local',
            password: 'password',
            phone: null,
            businessName: 'Cafe Transfer 2',
            branchName: 'Cabang A',
            branchCode: 'CA',
        );

        $tenant = $res['tenant'];
        $branchA = $res['branch'];
        $branchB = Branch::query()->create(['tenant_id' => $tenant->id, 'name' => 'Cabang B', 'code' => 'CB', 'is_active' => true]);
        $milk = Ingredient::query()->create(['tenant_id' => $tenant->id, 'name' => 'Susu', 'sku' => 'SUSU', 'unit' => 'ml']);
        Stock::query()->create(['branch_id' => $branchA->id, 'ingredient_id' => $milk->id, 'quantity' => 500, 'minimum_stock' => 100, 'average_cost' => 20]);

        $transfer = StockTransfer::query()->create([
            'tenant_id' => $tenant->id,
            'from_branch_id' => $branchA->id,
            'to_branch_id' => $branchB->id,
            'transfer_number' => 'TRF-OK',
            'status' => 'draft',
        ]);
        StockTransferItem::query()->create(['stock_transfer_id' => $transfer->id, 'ingredient_id' => $milk->id, 'quantity' => 200]);
        $inventory->completeTransfer($transfer);

        $this->assertEquals(300.0, (float) Stock::query()->where('branch_id', $branchA->id)->where('ingredient_id', $milk->id)->value('quantity'));
        $this->assertEquals(200.0, (float) Stock::query()->where('branch_id', $branchB->id)->where('ingredient_id', $milk->id)->value('quantity'));

        // Overdraw should throw RuntimeException when allow_negative_stock is 0
        $overTransfer = StockTransfer::query()->create([
            'tenant_id' => $tenant->id,
            'from_branch_id' => $branchA->id,
            'to_branch_id' => $branchB->id,
            'transfer_number' => 'TRF-OVER',
            'status' => 'draft',
        ]);
        StockTransferItem::query()->create(['stock_transfer_id' => $overTransfer->id, 'ingredient_id' => $milk->id, 'quantity' => 999]);

        $this->expectException(RuntimeException::class);
        $inventory->completeTransfer($overTransfer);
    }

    public function test_saas_admin_dashboard_access_and_management(): void
    {
        $onboarding = app(TenantOnboardingService::class);
        $res = $onboarding->registerTenantOwner(
            ownerName: 'Owner Biasa',
            email: 'normal@test.local',
            password: 'password',
            phone: null,
            businessName: 'Cafe Biasa',
            branchName: 'Cabang 1',
            branchCode: 'CB01',
        );

        // Non-platform admin cannot access /saas-admin
        $this->actingAs($res['user'])->get('/saas-admin')->assertStatus(403);

        $superAdmin = User::query()->create([
            'name' => 'Super Admin',
            'email' => 'admin@sajipos.test',
            'password' => 'password',
            'is_active' => true,
            'is_platform_admin' => true,
        ]);

        $this->actingAs($superAdmin)->get('/saas-admin')->assertStatus(200);

        Livewire::actingAs($superAdmin)
            ->test(SaasAdminDashboard::class)
            ->call('toggleTenantStatus', $res['tenant']->id)
            ->set('planName', 'Pro SaaS')
            ->set('planPrice', 500000)
            ->set('planBillingCycle', 'monthly')
            ->call('createPlan')
            ->set('newOwnerName', 'Owner Baru')
            ->set('newOwnerEmail', 'baru@saas.test')
            ->set('newOwnerPassword', 'password')
            ->set('newBusinessName', 'Boba Lab')
            ->set('newBranchName', 'Cabang Surabaya')
            ->set('newBranchCode', 'SBY01')
            ->call('createTenantFromAdmin')
            ->set('invoiceTenantId', $res['tenant']->id)
            ->set('invoiceAmount', 349000)
            ->set('invoiceMethod', 'bank_transfer')
            ->set('invoiceStatus', 'pending')
            ->call('createManualInvoice')
            ->set('adminName', 'Admin Dua')
            ->set('adminEmail', 'admin2@sajipos.test')
            ->set('adminPassword', 'password')
            ->call('createPlatformAdmin');

        $this->assertEquals('suspended', $res['tenant']->fresh()->status);
        $this->assertDatabaseHas('plans', ['name' => 'Pro SaaS', 'price' => 500000]);
        $this->assertDatabaseHas('tenants', ['name' => 'Boba Lab']);
        $this->assertDatabaseHas('users', ['email' => 'admin2@sajipos.test', 'is_platform_admin' => 1]);
        $this->assertDatabaseHas('subscription_payments', ['amount' => 349000, 'status' => 'pending']);

        foreach (['overview', 'tenants', 'users', 'domains', 'plans', 'billing', 'permissions'] as $sec) {
            $this->actingAs($superAdmin)->get('/saas-admin?section='.$sec)->assertStatus(200);
        }
    }

    public function test_public_branch_storefront_customer_order(): void
    {
        $onboarding = app(TenantOnboardingService::class);
        $growthId = Plan::query()->where('name', 'Growth')->value('id');
        $res = $onboarding->registerTenantOwner(
            ownerName: 'Rina',
            email: 'store@test.local',
            password: 'password',
            phone: null,
            businessName: 'Kedai Senja',
            branchName: 'Cabang Malang',
            branchCode: 'MLG01',
            planId: $growthId,
        );

        $tenant = $res['tenant'];
        $branch = $res['branch'];
        $branch->settings()->where('key', 'tax_rate')->update(['value' => '0']);

        $beans = Ingredient::query()->create(['tenant_id' => $tenant->id, 'name' => 'Kopi', 'sku' => 'KOPI-01', 'unit' => 'gram']);
        Stock::query()->create(['branch_id' => $branch->id, 'ingredient_id' => $beans->id, 'quantity' => 1000, 'minimum_stock' => 100, 'average_cost' => 200]);

        $product = Product::query()->create([
            'tenant_id' => $tenant->id,
            'name' => 'Latte Senja',
            'sku' => 'LAT-01',
            'base_price' => 20000,
            'track_stock' => true,
            'is_active' => true,
        ]);
        ProductBranch::query()->create(['product_id' => $product->id, 'branch_id' => $branch->id, 'price' => 22000, 'is_available' => true]);
        ProductRecipe::query()->create(['product_id' => $product->id, 'variant_id' => null, 'ingredient_id' => $beans->id, 'quantity' => 20]);

        $this->get('/order')->assertStatus(404);
        $this->get("/store/{$tenant->slug}/{$branch->code}")->assertStatus(200);

        Livewire::test(BranchStorefront::class, ['tenantSlug' => $tenant->slug, 'branchCode' => $branch->code])
            ->call('selectProduct', $product->id)
            ->set('memberMode', 'new_member')
            ->set('customerName', 'Dewi Anggraini')
            ->set('customerPhone', '081233344455')
            ->set('orderType', 'take_away')
            ->set('paymentMethod', 'qris')
            ->call('submitOrder')
            ->assertSet('errorMessage', null);

        $order = Order::query()->where('tenant_id', $tenant->id)->firstOrFail();
        $this->assertEquals('storefront', $order->source);
        $this->assertEquals('pending_payment', $order->status);
        $this->assertEquals('pending', $order->payments()->first()->status);
        $this->assertNull($order->cashier_id);
        $this->assertEquals(22000.0, (float) $order->total);

        // Before cashier validation: stock is NOT deducted and loyalty points are 0
        $this->assertEquals(1000.0, (float) Stock::query()->where('branch_id', $branch->id)->where('ingredient_id', $beans->id)->value('quantity'));
        $customer = Customer::query()->where('tenant_id', $tenant->id)->where('phone', '081233344455')->firstOrFail();
        $this->assertTrue($customer->is_member);
        $this->assertEquals(0, $customer->pointsBalance());

        // Cashier validates payment -> status becomes paid, stock deducted (980g), journals posted
        $this->actingAs($res['user'])->withSession([
            \App\Services\TenantContextService::SESSION_TENANT_ID => $tenant->id,
            \App\Services\TenantContextService::SESSION_BRANCH_ID => $branch->id,
        ]);
        app(\App\Services\TenantContextService::class)->clearPermissionCache();

        Livewire::test(OrdersIndex::class)
            ->call('validatePayment', $order->id, false);

        $order->refresh();
        $this->assertEquals('paid', $order->status);
        $this->assertEquals('paid', $order->payments()->first()->status);
        $this->assertEquals($res['user']->id, $order->cashier_id);
        $this->assertEquals(980.0, (float) Stock::query()->where('branch_id', $branch->id)->where('ingredient_id', $beans->id)->value('quantity'));

        // Cashier marks order completed -> loyalty points awarded (2 pts)
        Livewire::test(OrdersIndex::class)
            ->call('markCompleted', $order->id);

        $this->assertEquals('completed', $order->fresh()->status);
        $this->assertEquals(2, $customer->pointsBalance());

        // Ordering as existing member by customer_number links directly to Dewi
        Livewire::test(BranchStorefront::class, ['tenantSlug' => $tenant->slug, 'branchCode' => $branch->code])
            ->call('selectProduct', $product->id)
            ->set('memberMode', 'existing_member')
            ->set('memberLookup', $customer->customer_number)
            ->set('orderType', 'take_away')
            ->set('paymentMethod', 'qris')
            ->call('submitOrder')
            ->assertHasNoErrors()
            ->assertSet('errorMessage', null);

        $memberOrder = Order::query()->where('tenant_id', $tenant->id)->latest('id')->firstOrFail();
        $this->assertEquals($customer->id, $memberOrder->customer_id);

        // Ordering as non_member without WhatsApp/phone (optional) creates pending_payment, and cancelling keeps stock untouched
        Livewire::test(BranchStorefront::class, ['tenantSlug' => $tenant->slug, 'branchCode' => $branch->code])
            ->call('selectProduct', $product->id)
            ->set('memberMode', 'non_member')
            ->set('customerName', 'Tamu Walk-in')
            ->set('customerPhone', '')
            ->set('orderType', 'dine_in')
            ->set('paymentMethod', 'cash')
            ->call('submitOrder')
            ->assertHasNoErrors()
            ->assertSet('errorMessage', null);

        $secondOrder = Order::query()->where('tenant_id', $tenant->id)->latest('id')->firstOrFail();
        $this->assertEquals('pending_payment', $secondOrder->status);

        Livewire::test(OrdersIndex::class)
            ->call('cancelPendingOrder', $secondOrder->id);

        $this->assertEquals('cancelled', $secondOrder->fresh()->status);
        $this->assertEquals(980.0, (float) Stock::query()->where('branch_id', $branch->id)->where('ingredient_id', $beans->id)->value('quantity'));
    }

    public function test_branch_domain_resolution_and_strict_tenant_login_isolation(): void
    {
        $onboarding = app(TenantOnboardingService::class);

        $kopiRes = $onboarding->registerTenantOwner(
            ownerName: 'Rina Kopi',
            email: 'rina@kopisenja.test',
            password: 'password',
            phone: null,
            businessName: 'Kopi Senja',
            branchName: 'Cabang Banyuwangi',
            branchCode: 'BW01',
        );

        $kopiTenant = $kopiRes['tenant'];
        $branchBw = $kopiRes['branch'];
        $branchJm = Branch::query()->create([
            'tenant_id' => $kopiTenant->id,
            'name' => 'Cabang Jember',
            'code' => 'JM01',
            'is_active' => true,
        ]);

        Domain::query()->create([
            'tenant_id' => $kopiTenant->id,
            'branch_id' => $branchJm->id,
            'domain' => 'jm01.kopi-senja.localhost',
            'is_primary' => true,
            'is_active' => true,
        ]);

        // Cashier scoped only to BW01
        $kasirBw = User::query()->create([
            'name' => 'Kasir BW01',
            'email' => 'kasir-bw@kopisenja.test',
            'password' => 'password',
            'is_active' => true,
        ]);
        TenantUser::query()->create(['tenant_id' => $kopiTenant->id, 'user_id' => $kasirBw->id, 'status' => 'active', 'joined_at' => now()]);
        $kasirRole = Role::query()->where('tenant_id', $kopiTenant->id)->where('name', 'Kasir')->firstOrFail();
        UserRole::query()->create(['user_id' => $kasirBw->id, 'role_id' => $kasirRole->id, 'tenant_id' => $kopiTenant->id, 'branch_id' => $branchBw->id]);

        // Second tenant owner (Matcha Lab)
        $matchaRes = $onboarding->registerTenantOwner(
            ownerName: 'Sinta Matcha',
            email: 'sinta@matcha.test',
            password: 'password',
            phone: null,
            businessName: 'Matcha Lab',
            branchName: 'Cabang Jakarta',
            branchCode: 'JKT01',
        );

        // Unknown domain -> 404
        $this->get('http://unknown-cafe.localhost/')->assertStatus(404);

        // Tenant domain root renders branch storefront directly
        $this->get('http://kopi-senja.localhost/')
            ->assertStatus(200)
            ->assertSee('Kopi Senja')
            ->assertSee('Cabang Banyuwangi');

        $this->get('http://jm01.kopi-senja.localhost/')
            ->assertStatus(200)
            ->assertSee('Cabang Jember');

        // Login on kopi-senja.localhost rejects Matcha Lab user
        $this->withServerVariables(['HTTP_HOST' => 'kopi-senja.localhost']);
        app(\App\Services\DomainContextService::class)->setHost('kopi-senja.localhost');

        Livewire::test(Login::class)
            ->set('email', 'sinta@matcha.test')
            ->set('password', 'password')
            ->call('login')
            ->assertHasErrors('email');
        $this->assertGuest();

        // Login on kopi-senja.localhost accepts BW01 cashier
        Livewire::test(Login::class)
            ->set('email', 'kasir-bw@kopisenja.test')
            ->set('password', 'password')
            ->call('login')
            ->assertHasNoErrors();
        $this->assertAuthenticatedAs($kasirBw);

        auth()->logout();

        // Login on jm01.kopi-senja.localhost rejects BW01-only cashier
        app(\App\Services\DomainContextService::class)->setHost('jm01.kopi-senja.localhost');

        Livewire::test(Login::class)
            ->set('email', 'kasir-bw@kopisenja.test')
            ->set('password', 'password')
            ->call('login')
            ->assertHasErrors('email');
        $this->assertGuest();

        // Login on jm01.kopi-senja.localhost accepts Kopi Senja Owner (branch_id null)
        Livewire::test(Login::class)
            ->set('email', 'rina@kopisenja.test')
            ->set('password', 'password')
            ->call('login')
            ->assertHasNoErrors();
        $this->assertAuthenticatedAs($kopiRes['user']);
    }

    public function test_expired_trial_locks_operational_routes_and_storefront_until_renewed(): void
    {
        $onboarding = app(TenantOnboardingService::class);
        $res = $onboarding->registerTenantOwner(
            ownerName: 'Dian',
            email: 'dian@trial.test',
            password: 'password',
            phone: null,
            businessName: 'Cafe Trial',
            branchName: 'Cabang 1',
            branchCode: 'TR01',
        );

        $tenant = $res['tenant'];
        $branch = $res['branch'];
        $user = $res['user'];
        $plan = Plan::query()->firstOrFail();

        $this->actingAs($user)->get('/pos')->assertStatus(200);

        // Expire trial
        $tenant->activeSubscription()->update([
            'trial_ends_at' => now()->subHour(),
            'end_date' => now()->subDay()->toDateString(),
        ]);
        app(\App\Services\SubscriptionGuardService::class)->clearCache($tenant->id);

        // Operational routes redirect to /subscription and transition status to expired
        $this->actingAs($user)->get('/pos')->assertRedirect(route('subscription'));
        $this->assertEquals('expired', $tenant->activeSubscription()->first()->status);
        $this->assertDatabaseHas('subscription_histories', ['action' => 'trial_expired']);

        // Storefront indicates closed due to expired subscription
        $this->get("/store/{$tenant->slug}/{$branch->code}")
            ->assertStatus(200)
            ->assertSee('Outlet Sementara Tidak Menerima Pesanan Online');

        // /subscription remains accessible to renew
        $this->actingAs($user)->get('/subscription')->assertStatus(200);

        Livewire::actingAs($user)
            ->test(SubscriptionManager::class)
            ->call('switchPlan', $plan->id);

        $this->assertEquals('active', $tenant->activeSubscription()->first()->status);
        $this->actingAs($user)->get('/pos')->assertStatus(200);
    }

    public function test_starter_plan_locks_loyalty_and_full_accounting_until_upgraded(): void
    {
        $onboarding = app(TenantOnboardingService::class);
        $pos = app(PosOrderService::class);
        $starter = Plan::query()->where('name', 'Starter')->firstOrFail();
        $growth = Plan::query()->where('name', 'Growth')->firstOrFail();

        $res = $onboarding->registerTenantOwner(
            ownerName: 'Tika',
            email: 'tika@starter.test',
            password: 'password',
            phone: null,
            businessName: 'Warung Starter',
            branchName: 'Cabang 1',
            branchCode: 'ST01',
            planId: $starter->id,
        );

        $tenant = $res['tenant'];
        $branch = $res['branch'];
        $user = $res['user'];

        // Accounting page shows lock gate on Starter (basic)
        $this->actingAs($user)->get('/accounting')
            ->assertStatus(200)
            ->assertSee('Modul Akuntansi Penuh Terkunci');

        // Loyalty tab is locked on Starter
        Livewire::actingAs($user)
            ->test(CustomerLoyalty::class)
            ->set('tab', 'loyalty')
            ->assertSee('Program Loyalty & Reward Terkunci');

        // POS checkout on Starter does not award loyalty points
        $product = Product::query()->create([
            'tenant_id' => $tenant->id,
            'name' => 'Es Teh',
            'sku' => 'TEH-01',
            'base_price' => 20000,
            'track_stock' => false,
            'is_active' => true,
        ]);
        $member = Customer::query()->create([
            'tenant_id' => $tenant->id,
            'customer_number' => 'C-0001',
            'name' => 'Ali',
            'is_member' => true,
            'membership_status' => 'active',
            'registered_at' => now(),
        ]);
        $pos->checkout(
            tenantId: $tenant->id,
            branchId: $branch->id,
            cashierId: $user->id,
            customerId: $member->id,
            orderType: 'dine_in',
            cartItems: [['product_id' => $product->id, 'quantity' => 1]],
            payments: [['method' => 'cash', 'amount' => 20000]],
            discount: 0,
            taxRate: 0,
        );
        $this->assertEquals(0, $member->pointsBalance());

        // Upgrade to Growth -> unlocks both Full Accounting and Loyalty
        Livewire::actingAs($user)
            ->test(SubscriptionManager::class)
            ->call('switchPlan', $growth->id);

        $this->actingAs($user)->get('/accounting')
            ->assertStatus(200)
            ->assertDontSee('Modul Akuntansi Penuh Terkunci');

        $pos->checkout(
            tenantId: $tenant->id,
            branchId: $branch->id,
            cashierId: $user->id,
            customerId: $member->id,
            orderType: 'dine_in',
            cartItems: [['product_id' => $product->id, 'quantity' => 1]],
            payments: [['method' => 'cash', 'amount' => 20000]],
            discount: 0,
            taxRate: 0,
        );
        $this->assertEquals(2, $member->pointsBalance());
    }

    public function test_dynamic_tenant_scoped_sidebar_and_route_permission_locking(): void
    {
        $onboarding = app(TenantOnboardingService::class);
        $growth = Plan::query()->where('name', 'Growth')->firstOrFail();

        $tenantARes = $onboarding->registerTenantOwner(
            ownerName: 'Owner A',
            email: 'ownera@rbac.test',
            password: 'password',
            phone: null,
            businessName: 'Cafe Alpha',
            branchName: 'Cabang Alpha',
            branchCode: 'AL01',
            planId: $growth->id,
        );
        $tenantA = $tenantARes['tenant'];
        $ownerA = $tenantARes['user'];

        $tenantBRes = $onboarding->registerTenantOwner(
            ownerName: 'User Multi',
            email: 'multi@rbac.test',
            password: 'password',
            phone: null,
            businessName: 'Cafe Beta',
            branchName: 'Cabang Beta',
            branchCode: 'BT01',
            planId: $growth->id,
        );
        $tenantB = $tenantBRes['tenant'];
        $multiUser = $tenantBRes['user']; // Owner in Tenant B

        // Invite multiUser as Kasir in Tenant A
        TenantUser::query()->create([
            'tenant_id' => $tenantA->id,
            'user_id' => $multiUser->id,
            'status' => 'active',
            'joined_at' => now(),
        ]);
        $kasirRoleA = Role::query()->where('tenant_id', $tenantA->id)->where('name', 'Kasir')->firstOrFail();
        UserRole::query()->create([
            'user_id' => $multiUser->id,
            'role_id' => $kasirRoleA->id,
            'tenant_id' => $tenantA->id,
            'branch_id' => null,
        ]);

        // Acting on Tenant A as Kasir
        $this->actingAs($multiUser)
            ->withSession([
                \App\Services\TenantContextService::SESSION_TENANT_ID => $tenantA->id,
                \App\Services\TenantContextService::SESSION_BRANCH_ID => $tenantARes['branch']->id,
            ]);

        $this->get('/dashboard')
            ->assertStatus(200)
            ->assertSee('Kasir POS')
            ->assertDontSee('Akuntansi & Jurnal')
            ->assertDontSee('Cabang, Role & Pengaturan');

        $this->get('/pos')->assertStatus(200);
        $this->get('/catalog')->assertStatus(403);
        $this->get('/accounting')->assertStatus(403);
        $this->get('/settings')->assertStatus(403);

        // Owner A dynamically grants catalog.manage to Tenant A's Kasir role
        $catalogPerm = Permission::query()->where('name', 'catalog.manage')->firstOrFail();
        $this->actingAs($ownerA)->withSession([
            \App\Services\TenantContextService::SESSION_TENANT_ID => $tenantA->id,
            \App\Services\TenantContextService::SESSION_BRANCH_ID => $tenantARes['branch']->id,
        ]);
        app(\App\Services\TenantContextService::class)->clearPermissionCache();

        Livewire::test(SettingsManager::class)
            ->call('toggleRolePermission', $kasirRoleA->id, $catalogPerm->id);

        // Now multiUser on Tenant A can access /catalog and sees it in sidebar
        $this->actingAs($multiUser)->withSession([
            \App\Services\TenantContextService::SESSION_TENANT_ID => $tenantA->id,
            \App\Services\TenantContextService::SESSION_BRANCH_ID => $tenantARes['branch']->id,
        ]);
        app(\App\Services\TenantContextService::class)->clearPermissionCache();

        $this->get('/dashboard')->assertStatus(200)->assertSee('Katalog & Resep');
        $this->get('/catalog')->assertStatus(200);
        $this->get('/accounting')->assertStatus(403);

        // Switch multiUser to Tenant B (where multiUser is Owner) -> full access
        $this->actingAs($multiUser)->withSession([
            \App\Services\TenantContextService::SESSION_TENANT_ID => $tenantB->id,
            \App\Services\TenantContextService::SESSION_BRANCH_ID => $tenantBRes['branch']->id,
        ]);
        app(\App\Services\TenantContextService::class)->clearPermissionCache();

        $this->get('/dashboard')->assertStatus(200)->assertSee('Akuntansi & Jurnal');
        $this->get('/accounting')->assertStatus(200);
        $this->get('/settings')->assertStatus(200);

        // Draft role modal discard does not persist; saved role can be deleted
        $posPerm = Permission::query()->where('name', 'pos.access')->firstOrFail();
        Livewire::test(SettingsManager::class)
            ->call('openCreateRoleModal')
            ->set('newRoleName', 'Draft Batal')
            ->set('newRolePermissionIds', [$posPerm->id])
            ->call('discardCreateRole')
            ->assertSet('showCreateRoleModal', false);

        $this->assertDatabaseMissing('roles', ['tenant_id' => $tenantB->id, 'name' => 'Draft Batal']);

        Livewire::test(SettingsManager::class)
            ->call('openCreateRoleModal')
            ->set('newRoleName', 'Barista Senior')
            ->set('newRolePermissionIds', [$posPerm->id])
            ->call('createRole');

        $newRole = Role::query()->where('tenant_id', $tenantB->id)->where('name', 'Barista Senior')->firstOrFail();
        $this->assertTrue($newRole->permissions->contains('id', $posPerm->id));

        Livewire::test(SettingsManager::class)->call('deleteRole', $newRole->id);
        $this->assertDatabaseMissing('roles', ['id' => $newRole->id]);

        // Clearing numeric inputs in PosTerminal does not throw PropertyNotFoundException
        Livewire::test(PosTerminal::class)
            ->set('discount', '')
            ->set('cashTendered', '')
            ->set('splitAmount', '')
            ->assertStatus(200);
    }

    public function test_static_qris_resolution_and_upload_for_tenant_and_branch(): void
    {
        \Illuminate\Support\Facades\Storage::fake('public');

        $onboarding = app(TenantOnboardingService::class);
        $qrisService = app(\App\Services\QrisService::class);

        $res = $onboarding->registerTenantOwner(
            ownerName: 'Owner QR',
            email: 'qr@test.local',
            password: 'password',
            phone: null,
            businessName: 'Cafe QR',
            branchName: 'Cabang 1',
            branchCode: 'QR01',
        );

        $tenant = $res['tenant'];
        $branch1 = $res['branch'];
        $branch2 = Branch::query()->create(['tenant_id' => $tenant->id, 'name' => 'Cabang 2', 'code' => 'QR02', 'is_active' => true]);

        $this->actingAs($res['user'])->withSession([
            \App\Services\TenantContextService::SESSION_TENANT_ID => $tenant->id,
            \App\Services\TenantContextService::SESSION_BRANCH_ID => $branch1->id,
        ]);

        // Upload Tenant default QRIS + Branch 1 override QRIS
        $tenantFile = \Illuminate\Http\UploadedFile::fake()->image('tenant-qris.png');
        $branchFile = \Illuminate\Http\UploadedFile::fake()->image('branch1-qris.png');

        Livewire::test(SettingsManager::class)
            ->set('tenantQrisMerchantName', 'CAFE QR PUSAT')
            ->set('tenantQrisNmid', 'ID10001')
            ->set('tenantQrisFile', $tenantFile)
            ->set('branchQrisMerchantName', 'CAFE QR CABANG 1')
            ->set('branchQrisFile', $branchFile)
            ->call('saveSettings')
            ->assertHasNoErrors();

        // Branch 1 uses branch QRIS; Branch 2 has no QRIS yet
        $resolved1 = $qrisService->resolveForBranch($tenant->fresh(), $branch1->fresh());
        $resolved2 = $qrisService->resolveForBranch($tenant->fresh(), $branch2->fresh());

        $this->assertEquals('branch', $resolved1['source']);
        $this->assertEquals('CAFE QR CABANG 1', $resolved1['merchant_name']);
        $this->assertNotNull($resolved1['url']);

        $this->assertNull($resolved2['url']);

        // Selecting QRIS on PosTerminal displays static QRIS card
        Livewire::test(PosTerminal::class)
            ->set('primaryMethod', 'qris')
            ->assertSee('QRIS Statis')
            ->assertSee('CAFE QR CABANG 1');
    }

    public function test_product_reward_redemption_deducts_branch_stock_and_posts_cogs_while_voucher_does_not(): void
    {
        $onboarding = app(TenantOnboardingService::class);
        $res = $onboarding->registerTenantOwner(
            ownerName: 'Raka',
            email: 'raka@rewardstock.test',
            password: 'password',
            phone: null,
            businessName: 'Kopi Reward',
            branchName: 'Cabang Utama',
            branchCode: 'RW01',
        );

        $tenant = $res['tenant'];
        $branch = $res['branch'];
        $user = $res['user'];

        $growthPlan = Plan::query()->where('name', 'like', '%Growth%')->first();
        if ($growthPlan) {
            $tenant->activeSubscription()->update(['plan_id' => $growthPlan->id]);
            app(\App\Services\SubscriptionGuardService::class)->clearCache($tenant->id);
        }

        $ingredient = Ingredient::query()->create([
            'tenant_id' => $tenant->id,
            'name' => 'Biji Kopi',
            'sku' => 'ING-RW-01',
            'unit' => 'gram',
            'is_active' => true,
        ]);

        $stock = Stock::query()->create([
            'branch_id' => $branch->id,
            'ingredient_id' => $ingredient->id,
            'quantity' => 100,
            'minimum_stock' => 10,
            'average_cost' => 250,
        ]);

        $category = \App\Models\Category::query()->create([
            'tenant_id' => $tenant->id,
            'name' => 'Kopi',
            'is_active' => true,
        ]);

        $product = Product::query()->create([
            'tenant_id' => $tenant->id,
            'category_id' => $category->id,
            'name' => 'Espresso',
            'sku' => 'ESP-01',
            'base_price' => 18000,
            'track_stock' => true,
            'is_active' => true,
        ]);

        ProductRecipe::query()->create([
            'product_id' => $product->id,
            'ingredient_id' => $ingredient->id,
            'quantity' => 15,
        ]);

        $program = LoyaltyProgram::query()->create([
            'tenant_id' => $tenant->id,
            'name' => 'Member Rewards',
            'type' => 'points',
            'target_amount' => 10000,
            'is_active' => true,
        ]);

        $productReward = Reward::query()->create([
            'program_id' => $program->id,
            'product_id' => $product->id,
            'name' => 'Gratis Espresso',
            'required_amount' => 10,
            'is_active' => true,
        ]);

        $voucherReward = Reward::query()->create([
            'program_id' => $program->id,
            'name' => 'Voucher Rp 10.000',
            'required_amount' => 10,
            'is_active' => true,
        ]);

        $customer = Customer::query()->create([
            'tenant_id' => $tenant->id,
            'customer_number' => 'CUST-RW-01',
            'name' => 'Budi Member',
            'is_member' => true,
            'membership_status' => 'active',
        ]);

        \App\Models\LoyaltyTransaction::query()->create([
            'customer_id' => $customer->id,
            'program_id' => $program->id,
            'type' => 'earn',
            'amount' => 50,
            'description' => 'Saldo awal',
            'created_at' => now(),
        ]);

        $loyaltyService = app(LoyaltyService::class);

        // 1. Redeem product reward -> deducts 15g stock & posts COGS 15 * 250 = 3750
        $redemption1 = $loyaltyService->redeemReward($customer, $productReward, null, 1, $branch->id, $user->id);

        $this->assertEquals(85.0, (float) $stock->fresh()->quantity);
        $this->assertDatabaseHas('stock_movements', [
            'branch_id' => $branch->id,
            'ingredient_id' => $ingredient->id,
            'movement_type' => 'out',
            'reference_type' => \App\Models\RewardRedemption::class,
            'reference_id' => $redemption1->id,
            'quantity' => -15.0,
        ]);
        $this->assertDatabaseHas('financial_transactions', [
            'tenant_id' => $tenant->id,
            'branch_id' => $branch->id,
            'transaction_type' => 'cogs',
            'idempotency_key' => "reward-redeem-{$redemption1->id}",
        ]);

        // 2. Redeem voucher reward -> points deducted, stock untouched
        $redemption2 = $loyaltyService->redeemReward($customer, $voucherReward, null, 1, $branch->id, $user->id);

        $this->assertEquals(85.0, (float) $stock->fresh()->quantity);
        $this->assertDatabaseMissing('stock_movements', [
            'reference_type' => \App\Models\RewardRedemption::class,
            'reference_id' => $redemption2->id,
        ]);
    }
}
