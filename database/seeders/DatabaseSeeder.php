<?php

namespace Database\Seeders;

use App\Models\Branch;
use App\Models\BranchSetting;
use App\Models\Category;
use App\Models\Customer;
use App\Models\Domain;
use App\Models\Ingredient;
use App\Models\LoyaltyProgram;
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
use App\Models\StockAdjustment;
use App\Models\StockAdjustmentItem;
use App\Models\StockTransfer;
use App\Models\StockTransferItem;
use App\Models\Subscription;
use App\Models\SubscriptionHistory;
use App\Models\SubscriptionPayment;
use App\Models\Supplier;
use App\Models\Tenant;
use App\Models\TenantUser;
use App\Models\User;
use App\Models\UserRole;
use App\Services\AccountingService;
use App\Services\InventoryService;
use App\Services\PosOrderService;
use App\Services\TenantOnboardingService;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $permissions = [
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
        ];

        foreach ($permissions as $perm) {
            Permission::query()->firstOrCreate(['name' => $perm['name']], $perm);
        }

        $starter = Plan::query()->firstOrCreate(['name' => 'Starter'], ['price' => 149000, 'billing_cycle' => 'monthly', 'is_active' => true]);
        $growth = Plan::query()->firstOrCreate(['name' => 'Growth'], ['price' => 349000, 'billing_cycle' => 'monthly', 'is_active' => true]);
        $enterprise = Plan::query()->firstOrCreate(['name' => 'Enterprise'], ['price' => 799000, 'billing_cycle' => 'monthly', 'is_active' => true]);

        $planFeatures = [
            [$starter->id, 'max_branches', '1'],
            [$starter->id, 'max_users', '5'],
            [$starter->id, 'loyalty_module', 'false'],
            [$starter->id, 'accounting_module', 'basic'],
            [$growth->id, 'max_branches', '5'],
            [$growth->id, 'max_users', '25'],
            [$growth->id, 'loyalty_module', 'true'],
            [$growth->id, 'accounting_module', 'full'],
            [$enterprise->id, 'max_branches', '99'],
            [$enterprise->id, 'max_users', '100'],
            [$enterprise->id, 'loyalty_module', 'true'],
            [$enterprise->id, 'accounting_module', 'full'],
        ];

        foreach ($planFeatures as [$planId, $key, $value]) {
            PlanFeature::query()->firstOrCreate(
                ['plan_id' => $planId, 'feature_key' => $key],
                ['feature_value' => $value]
            );
        }

        $onboarding = app(TenantOnboardingService::class);
        $accounting = app(AccountingService::class);
        $inventory = app(InventoryService::class);
        $pos = app(PosOrderService::class);

        $owner = User::query()->create([
            'name' => 'Rina Kartika',
            'email' => 'owner@kopisenja.test',
            'password' => 'password',
            'phone' => '081234567890',
            'is_active' => true,
            'is_platform_admin' => false,
        ]);

        User::query()->create([
            'name' => 'Platform Super Admin',
            'email' => 'superadmin@sajipos.test',
            'password' => 'password',
            'phone' => '080012345678',
            'is_active' => true,
            'is_platform_admin' => true,
        ]);

        $cashier = User::query()->create([
            'name' => 'Bima Pratama',
            'email' => 'kasir@kopisenja.test',
            'password' => 'password',
            'phone' => '081298765432',
            'is_active' => true,
        ]);

        $warehouse = User::query()->create([
            'name' => 'Dina Lestari',
            'email' => 'gudang@kopisenja.test',
            'password' => 'password',
            'phone' => '081345678901',
            'is_active' => true,
        ]);

        $finance = User::query()->create([
            'name' => 'Hendra Wijaya',
            'email' => 'finance@kopisenja.test',
            'password' => 'password',
            'phone' => '081377788899',
            'is_active' => true,
        ]);

        $tenant = Tenant::query()->create([
            'name' => 'Kopi Senja',
            'slug' => 'kopi-senja',
            'status' => 'active',
        ]);

        foreach ([$owner, $cashier, $warehouse, $finance] as $staff) {
            TenantUser::query()->create([
                'tenant_id' => $tenant->id,
                'user_id' => $staff->id,
                'status' => 'active',
                'joined_at' => now()->subDays(30),
            ]);
        }

        $branchBw = Branch::query()->create([
            'tenant_id' => $tenant->id,
            'name' => 'Cabang Banyuwangi',
            'code' => 'BW01',
            'address' => 'Jl. Jenderal Ahmad Yani No. 45, Banyuwangi',
            'is_default' => true,
            'is_active' => true,
        ]);

        $branchJm = Branch::query()->create([
            'tenant_id' => $tenant->id,
            'name' => 'Cabang Jember',
            'code' => 'JM01',
            'address' => 'Jl. Kalimantan No. 18, Jember',
            'is_default' => false,
            'is_active' => true,
        ]);

        Domain::query()->create([
            'tenant_id' => $tenant->id,
            'branch_id' => $branchBw->id,
            'domain' => 'kopi-senja.localhost',
            'is_primary' => true,
            'is_active' => true,
        ]);
        Domain::query()->create([
            'tenant_id' => $tenant->id,
            'branch_id' => $branchBw->id,
            'domain' => 'bw01.kopi-senja.localhost',
            'is_primary' => false,
            'is_active' => true,
        ]);
        Domain::query()->create([
            'tenant_id' => $tenant->id,
            'branch_id' => $branchJm->id,
            'domain' => 'jm01.kopi-senja.localhost',
            'is_primary' => true,
            'is_active' => true,
        ]);

        BranchSetting::query()->create(['branch_id' => $branchBw->id, 'key' => 'tax_rate', 'value' => '11']);
        BranchSetting::query()->create(['branch_id' => $branchBw->id, 'key' => 'allow_negative_stock', 'value' => '0']);
        BranchSetting::query()->create(['branch_id' => $branchBw->id, 'key' => 'receipt_footer', 'value' => 'Terima kasih sudah ngopi di Kopi Senja!']);
        BranchSetting::query()->create(['branch_id' => $branchBw->id, 'key' => 'qris_merchant_name', 'value' => 'KOPI SENJA OFFICIAL']);
        BranchSetting::query()->create(['branch_id' => $branchBw->id, 'key' => 'qris_nmid', 'value' => 'ID1026000012345']);
        BranchSetting::query()->create(['branch_id' => $branchBw->id, 'key' => 'qris_image_path', 'value' => 'qris/kopi-senja-default.svg']);

        BranchSetting::query()->create(['branch_id' => $branchBw->id, 'key' => 'receipt_printer_width', 'value' => '80mm']);
        BranchSetting::query()->create(['branch_id' => $branchJm->id, 'key' => 'receipt_printer_width', 'value' => '80mm']);
        BranchSetting::query()->create(['branch_id' => $branchJm->id, 'key' => 'qris_merchant_name', 'value' => 'KOPI SENJA JEMBER (JM01)']);
        BranchSetting::query()->create(['branch_id' => $branchJm->id, 'key' => 'qris_nmid', 'value' => 'ID1026000099901']);
        BranchSetting::query()->create(['branch_id' => $branchJm->id, 'key' => 'qris_image_path', 'value' => 'qris/kopi-senja-jm01.svg']);

        $ownerRole = $onboarding->seedDefaultRolesForTenant($tenant);
        $cashierRole = Role::query()->where('tenant_id', $tenant->id)->where('name', 'Kasir')->firstOrFail();
        $warehouseRole = Role::query()->where('tenant_id', $tenant->id)->where('name', 'Petugas Gudang')->firstOrFail();
        $financeRole = Role::query()->where('tenant_id', $tenant->id)->where('name', 'Finance')->firstOrFail();

        UserRole::query()->create(['user_id' => $owner->id, 'role_id' => $ownerRole->id, 'tenant_id' => $tenant->id, 'branch_id' => null]);
        UserRole::query()->create(['user_id' => $cashier->id, 'role_id' => $cashierRole->id, 'tenant_id' => $tenant->id, 'branch_id' => $branchBw->id]);
        UserRole::query()->create(['user_id' => $warehouse->id, 'role_id' => $warehouseRole->id, 'tenant_id' => $tenant->id, 'branch_id' => null]);
        UserRole::query()->create(['user_id' => $finance->id, 'role_id' => $financeRole->id, 'tenant_id' => $tenant->id, 'branch_id' => null]);

        $accounting->ensureDefaultAccounts($tenant->id);

        $sub = Subscription::query()->create([
            'tenant_id' => $tenant->id,
            'plan_id' => $growth->id,
            'status' => 'active',
            'start_date' => now()->subDays(15)->toDateString(),
            'end_date' => now()->addDays(15)->toDateString(),
            'trial_ends_at' => now()->subDays(1),
        ]);

        SubscriptionPayment::query()->create([
            'subscription_id' => $sub->id,
            'invoice_number' => 'INV-SUB-202612-0001',
            'amount' => 349000,
            'payment_method' => 'bank_transfer',
            'status' => 'paid',
            'paid_at' => now()->subDays(15),
        ]);

        SubscriptionHistory::query()->create([
            'subscription_id' => $sub->id,
            'old_plan_id' => $starter->id,
            'new_plan_id' => $growth->id,
            'action' => 'upgraded',
            'created_at' => now()->subDays(15),
        ]);

        $catCoffee = Category::query()->create(['tenant_id' => $tenant->id, 'name' => 'Kopi & Espresso', 'is_active' => true]);
        $catNonCoffee = Category::query()->create(['tenant_id' => $tenant->id, 'name' => 'Non-Kopi & Matcha', 'is_active' => true]);
        $catPastry = Category::query()->create(['tenant_id' => $tenant->id, 'name' => 'Pastry & Snack', 'is_active' => true]);

        $susu = Ingredient::query()->create(['tenant_id' => $tenant->id, 'name' => 'Susu UHT Full Cream', 'sku' => 'ING-SUSU', 'unit' => 'ml']);
        $kopi = Ingredient::query()->create(['tenant_id' => $tenant->id, 'name' => 'Biji Kopi Arabika', 'sku' => 'ING-KOPI', 'unit' => 'gram']);
        $aren = Ingredient::query()->create(['tenant_id' => $tenant->id, 'name' => 'Sirup Gula Aren', 'sku' => 'ING-AREN', 'unit' => 'ml']);
        $matcha = Ingredient::query()->create(['tenant_id' => $tenant->id, 'name' => 'Matcha Uji Powder', 'sku' => 'ING-MTCH', 'unit' => 'gram']);
        $croissantIng = Ingredient::query()->create(['tenant_id' => $tenant->id, 'name' => 'Croissant Dough Butter', 'sku' => 'ING-CROI', 'unit' => 'pcs']);
        $coklat = Ingredient::query()->create(['tenant_id' => $tenant->id, 'name' => 'Bubuk Coklat Premium', 'sku' => 'ING-CHOC', 'unit' => 'gram']);

        foreach ([$susu, $kopi, $aren, $matcha, $croissantIng, $coklat] as $ing) {
            $minStock = match ($ing->sku) {
                'ING-SUSU' => 3000,
                'ING-KOPI' => 500,
                'ING-AREN' => 1000,
                'ING-MTCH' => 250,
                'ING-CROI' => 15,
                default => 300,
            };
            Stock::query()->create(['branch_id' => $branchBw->id, 'ingredient_id' => $ing->id, 'quantity' => 0, 'minimum_stock' => $minStock, 'average_cost' => 0]);
            Stock::query()->create(['branch_id' => $branchJm->id, 'ingredient_id' => $ing->id, 'quantity' => 0, 'minimum_stock' => $minStock, 'average_cost' => 0]);
        }

        $supRoastery = Supplier::query()->create(['tenant_id' => $tenant->id, 'name' => 'PT Roastery Nusantara', 'phone' => '0333-411200', 'address' => 'Surabaya']);
        $supDairy = Supplier::query()->create(['tenant_id' => $tenant->id, 'name' => 'CV Dairy Segar', 'phone' => '0333-422110', 'address' => 'Malang']);

        $po1 = PurchaseOrder::query()->create([
            'tenant_id' => $tenant->id,
            'branch_id' => $branchBw->id,
            'supplier_id' => $supDairy->id,
            'order_number' => 'PO-BW01-0001',
            'status' => 'draft',
            'payment_status' => 'unpaid',
            'ordered_at' => now()->subDays(5),
        ]);
        PurchaseOrderItem::query()->create(['purchase_order_id' => $po1->id, 'ingredient_id' => $susu->id, 'quantity' => 15000, 'unit_price' => 22]);
        PurchaseOrderItem::query()->create(['purchase_order_id' => $po1->id, 'ingredient_id' => $aren->id, 'quantity' => 5000, 'unit_price' => 65]);
        PurchaseOrderItem::query()->create(['purchase_order_id' => $po1->id, 'ingredient_id' => $croissantIng->id, 'quantity' => 60, 'unit_price' => 9500]);
        $inventory->receivePurchaseOrder($po1, $owner->id, true, 'bank');

        $po2 = PurchaseOrder::query()->create([
            'tenant_id' => $tenant->id,
            'branch_id' => $branchBw->id,
            'supplier_id' => $supRoastery->id,
            'order_number' => 'PO-BW01-0002',
            'status' => 'draft',
            'payment_status' => 'unpaid',
            'ordered_at' => now()->subDays(3),
        ]);
        PurchaseOrderItem::query()->create(['purchase_order_id' => $po2->id, 'ingredient_id' => $kopi->id, 'quantity' => 4000, 'unit_price' => 250]);
        PurchaseOrderItem::query()->create(['purchase_order_id' => $po2->id, 'ingredient_id' => $matcha->id, 'quantity' => 1000, 'unit_price' => 550]);
        PurchaseOrderItem::query()->create(['purchase_order_id' => $po2->id, 'ingredient_id' => $coklat->id, 'quantity' => 1500, 'unit_price' => 180]);
        $inventory->receivePurchaseOrder($po2, $owner->id, false);

        $po3 = PurchaseOrder::query()->create([
            'tenant_id' => $tenant->id,
            'branch_id' => $branchJm->id,
            'supplier_id' => $supRoastery->id,
            'order_number' => 'PO-JM01-0001',
            'status' => 'draft',
            'payment_status' => 'unpaid',
            'ordered_at' => now()->subDays(2),
        ]);
        PurchaseOrderItem::query()->create(['purchase_order_id' => $po3->id, 'ingredient_id' => $susu->id, 'quantity' => 8000, 'unit_price' => 23]);
        PurchaseOrderItem::query()->create(['purchase_order_id' => $po3->id, 'ingredient_id' => $kopi->id, 'quantity' => 2000, 'unit_price' => 260]);
        $inventory->receivePurchaseOrder($po3, $owner->id, true, 'cash');

        $transfer = StockTransfer::query()->create([
            'tenant_id' => $tenant->id,
            'from_branch_id' => $branchBw->id,
            'to_branch_id' => $branchJm->id,
            'transfer_number' => 'TRF-202612-0001',
            'status' => 'draft',
        ]);
        StockTransferItem::query()->create(['stock_transfer_id' => $transfer->id, 'ingredient_id' => $aren->id, 'quantity' => 1000]);
        $inventory->completeTransfer($transfer);

        $adj = StockAdjustment::query()->create([
            'branch_id' => $branchBw->id,
            'adjustment_number' => 'ADJ-BW01-0001',
            'reason' => 'Stock Opname Awal',
            'notes' => 'Penyesuaian stok uji coba kalibrasi mesin espresso',
            'status' => 'draft',
        ]);
        StockAdjustmentItem::query()->create(['adjustment_id' => $adj->id, 'ingredient_id' => $kopi->id, 'quantity_change' => -50]);
        $inventory->postAdjustment($adj, $warehouse->id);

        // Catalog: Products, Variants, Addons, Recipes
        $esKopiSusu = Product::query()->create([
            'tenant_id' => $tenant->id,
            'category_id' => $catCoffee->id,
            'name' => 'Es Kopi Susu Senja',
            'sku' => 'MENU-EKS',
            'description' => 'Espresso arabika house blend dengan susu UHT dan gula aren organik.',
            'base_price' => 18000,
            'track_stock' => true,
            'is_active' => true,
        ]);
        $eksReg = ProductVariant::query()->create(['product_id' => $esKopiSusu->id, 'name' => 'Regular', 'price' => 18000]);
        $eksLrg = ProductVariant::query()->create(['product_id' => $esKopiSusu->id, 'name' => 'Large', 'price' => 22000]);
        ProductAddon::query()->create(['product_id' => $esKopiSusu->id, 'group_name' => 'Kopi', 'name' => 'Extra Shot Espresso', 'additional_price' => 5000, 'is_active' => true]);
        ProductAddon::query()->create(['product_id' => $esKopiSusu->id, 'group_name' => 'Susu', 'name' => 'Upgrade Oat Milk', 'additional_price' => 7000, 'is_active' => true]);

        ProductRecipe::query()->create(['product_id' => $esKopiSusu->id, 'variant_id' => $eksReg->id, 'ingredient_id' => $susu->id, 'quantity' => 120]);
        ProductRecipe::query()->create(['product_id' => $esKopiSusu->id, 'variant_id' => $eksReg->id, 'ingredient_id' => $kopi->id, 'quantity' => 15]);
        ProductRecipe::query()->create(['product_id' => $esKopiSusu->id, 'variant_id' => $eksReg->id, 'ingredient_id' => $aren->id, 'quantity' => 20]);

        ProductRecipe::query()->create(['product_id' => $esKopiSusu->id, 'variant_id' => $eksLrg->id, 'ingredient_id' => $susu->id, 'quantity' => 180]);
        ProductRecipe::query()->create(['product_id' => $esKopiSusu->id, 'variant_id' => $eksLrg->id, 'ingredient_id' => $kopi->id, 'quantity' => 20]);
        ProductRecipe::query()->create(['product_id' => $esKopiSusu->id, 'variant_id' => $eksLrg->id, 'ingredient_id' => $aren->id, 'quantity' => 30]);

        $americano = Product::query()->create([
            'tenant_id' => $tenant->id,
            'category_id' => $catCoffee->id,
            'name' => 'Iced Americano',
            'sku' => 'MENU-AMR',
            'description' => 'Double shot espresso disajikan dingin dan segar.',
            'base_price' => 16000,
            'track_stock' => true,
            'is_active' => true,
        ]);
        ProductVariant::query()->create(['product_id' => $americano->id, 'name' => 'Hot', 'price' => 15000]);
        $amrIced = ProductVariant::query()->create(['product_id' => $americano->id, 'name' => 'Iced', 'price' => 16000]);
        ProductAddon::query()->create(['product_id' => $americano->id, 'group_name' => 'Kopi', 'name' => 'Extra Shot Espresso', 'additional_price' => 5000, 'is_active' => true]);
        ProductRecipe::query()->create(['product_id' => $americano->id, 'variant_id' => null, 'ingredient_id' => $kopi->id, 'quantity' => 18]);

        $matchaLatte = Product::query()->create([
            'tenant_id' => $tenant->id,
            'category_id' => $catNonCoffee->id,
            'name' => 'Signature Matcha Latte',
            'sku' => 'MENU-MTC',
            'description' => 'Matcha Uji autentik dipadukan dengan susu creamy.',
            'base_price' => 24000,
            'track_stock' => true,
            'is_active' => true,
        ]);
        ProductAddon::query()->create(['product_id' => $matchaLatte->id, 'group_name' => 'Susu', 'name' => 'Upgrade Oat Milk', 'additional_price' => 7000, 'is_active' => true]);
        ProductRecipe::query()->create(['product_id' => $matchaLatte->id, 'variant_id' => null, 'ingredient_id' => $matcha->id, 'quantity' => 12]);
        ProductRecipe::query()->create(['product_id' => $matchaLatte->id, 'variant_id' => null, 'ingredient_id' => $susu->id, 'quantity' => 160]);
        ProductBranch::query()->create(['product_id' => $matchaLatte->id, 'branch_id' => $branchJm->id, 'price' => 26000, 'is_available' => true]);

        $choco = Product::query()->create([
            'tenant_id' => $tenant->id,
            'category_id' => $catNonCoffee->id,
            'name' => 'Belgian Dark Choco',
            'sku' => 'MENU-CHC',
            'description' => 'Coklat pekat dengan susu segar pilihan.',
            'base_price' => 22000,
            'track_stock' => true,
            'is_active' => true,
        ]);
        ProductRecipe::query()->create(['product_id' => $choco->id, 'variant_id' => null, 'ingredient_id' => $coklat->id, 'quantity' => 25]);
        ProductRecipe::query()->create(['product_id' => $choco->id, 'variant_id' => null, 'ingredient_id' => $susu->id, 'quantity' => 150]);

        $croissant = Product::query()->create([
            'tenant_id' => $tenant->id,
            'category_id' => $catPastry->id,
            'name' => 'Butter Croissant',
            'sku' => 'MENU-CRS',
            'description' => 'Croissant renyah berlapis mentega Prancis hangat.',
            'base_price' => 20000,
            'track_stock' => true,
            'is_active' => true,
        ]);
        ProductRecipe::query()->create(['product_id' => $croissant->id, 'variant_id' => null, 'ingredient_id' => $croissantIng->id, 'quantity' => 1]);

        // Customers & Loyalty
        $guest = Customer::query()->create([
            'tenant_id' => $tenant->id,
            'customer_number' => 'C-00001',
            'name' => 'Budi Santoso',
            'phone' => '081211122233',
            'is_member' => false,
            'membership_status' => 'non_member',
        ]);

        $member1 = Customer::query()->create([
            'tenant_id' => $tenant->id,
            'customer_number' => 'C-00002',
            'name' => 'Sari Wulandari',
            'phone' => '081255566677',
            'email' => 'sari@example.test',
            'is_member' => true,
            'membership_status' => 'active',
            'registered_at' => now()->subDays(20),
        ]);

        $member2 = Customer::query()->create([
            'tenant_id' => $tenant->id,
            'customer_number' => 'C-00003',
            'name' => 'Andi Pratama',
            'phone' => '081388899900',
            'email' => 'andi@example.test',
            'is_member' => true,
            'membership_status' => 'active',
            'registered_at' => now()->subDays(10),
        ]);

        $program = LoyaltyProgram::query()->create([
            'tenant_id' => $tenant->id,
            'name' => 'Senja Club Points',
            'type' => 'points',
            'target_amount' => 10000,
            'is_active' => true,
        ]);

        Reward::query()->create(['program_id' => $program->id, 'product_id' => $esKopiSusu->id, 'variant_id' => $eksReg->id, 'name' => 'Gratis Es Kopi Susu Regular', 'required_amount' => 10, 'is_active' => true]);
        Reward::query()->create(['program_id' => $program->id, 'product_id' => $croissant->id, 'name' => 'Gratis Butter Croissant', 'required_amount' => 12, 'is_active' => true]);
        Reward::query()->create(['program_id' => $program->id, 'name' => 'Voucher Diskon Rp 20.000', 'required_amount' => 20, 'is_active' => true]);

        // Seed sample completed POS orders
        $pos->checkout(
            tenantId: $tenant->id,
            branchId: $branchBw->id,
            cashierId: $cashier->id,
            customerId: $member1->id,
            orderType: 'dine_in',
            cartItems: [
                ['product_id' => $esKopiSusu->id, 'variant_id' => $eksLrg->id, 'quantity' => 2],
                ['product_id' => $croissant->id, 'variant_id' => null, 'quantity' => 2],
            ],
            payments: [
                ['method' => 'qris', 'amount' => 93240, 'reference' => 'QRIS-20261204-01'],
            ],
            discount: 0,
            taxRate: 0.11,
        );

        $pos->checkout(
            tenantId: $tenant->id,
            branchId: $branchBw->id,
            cashierId: $cashier->id,
            customerId: $guest->id,
            orderType: 'take_away',
            cartItems: [
                ['product_id' => $matchaLatte->id, 'variant_id' => null, 'quantity' => 1],
                ['product_id' => $americano->id, 'variant_id' => $amrIced->id, 'quantity' => 1],
            ],
            payments: [
                ['method' => 'cash', 'amount' => 44400],
            ],
            discount: 0,
            taxRate: 0.11,
        );

        $pos->checkout(
            tenantId: $tenant->id,
            branchId: $branchBw->id,
            cashierId: $owner->id,
            customerId: $member2->id,
            orderType: 'dine_in',
            cartItems: [
                ['product_id' => $choco->id, 'variant_id' => null, 'quantity' => 3],
                ['product_id' => $esKopiSusu->id, 'variant_id' => $eksReg->id, 'quantity' => 2],
            ],
            payments: [
                ['method' => 'cash', 'amount' => 50000],
                ['method' => 'qris', 'amount' => 63220, 'reference' => 'SPLIT-QR-09'],
            ],
            discount: 0,
            taxRate: 0.11,
        );

        // Operational expense journal
        $rentAcc = $accounting->accountByCode($tenant->id, '5103');
        $utilAcc = $accounting->accountByCode($tenant->id, '5102');
        $bankAcc = $accounting->accountByCode($tenant->id, '1002');
        $accounting->postJournal(
            tenantId: $tenant->id,
            branchId: $branchBw->id,
            createdBy: $finance->id,
            transactionType: 'expense',
            transactionDate: now()->toDateString(),
            description: 'Pembayaran listrik, air, dan sewa bulanan Cabang Banyuwangi',
            lines: [
                ['account_id' => $rentAcc->id, 'debit' => 2500000, 'credit' => 0],
                ['account_id' => $utilAcc->id, 'debit' => 650000, 'credit' => 0],
                ['account_id' => $bankAcc->id, 'debit' => 0, 'credit' => 3150000],
            ],
            idempotencyKey: 'seed-expense-bw01-01',
        );

        // Second Tenant (Matcha Lab) where Rina is also invited, demonstrating Multi-Tenant switcher
        $tenant2 = Tenant::query()->create([
            'name' => 'Matcha Lab Studio',
            'slug' => 'matcha-lab',
            'status' => 'active',
        ]);
        TenantUser::query()->create([
            'tenant_id' => $tenant2->id,
            'user_id' => $owner->id,
            'status' => 'active',
            'joined_at' => now()->subDays(5),
        ]);
        $t2Branch = Branch::query()->create([
            'tenant_id' => $tenant2->id,
            'name' => 'Cabang Jakarta Selatan',
            'code' => 'JKT01',
            'address' => 'Jl. Senopati No. 12, Jakarta Selatan',
            'is_default' => true,
            'is_active' => true,
        ]);
        Domain::query()->create([
            'tenant_id' => $tenant2->id,
            'branch_id' => $t2Branch->id,
            'domain' => 'matcha-lab.localhost',
            'is_primary' => true,
            'is_active' => true,
        ]);
        $t2OwnerRole = $onboarding->seedDefaultRolesForTenant($tenant2);
        UserRole::query()->create(['user_id' => $owner->id, 'role_id' => $t2OwnerRole->id, 'tenant_id' => $tenant2->id, 'branch_id' => null]);
        $accounting->ensureDefaultAccounts($tenant2->id);
        Subscription::query()->create([
            'tenant_id' => $tenant2->id,
            'plan_id' => $starter->id,
            'status' => 'trial',
            'start_date' => now()->toDateString(),
            'end_date' => now()->addDays(14)->toDateString(),
            'trial_ends_at' => now()->addDays(14),
        ]);
        $t2Cat = Category::query()->create(['tenant_id' => $tenant2->id, 'name' => 'Artisan Matcha', 'is_active' => true]);
        Product::query()->create([
            'tenant_id' => $tenant2->id,
            'category_id' => $t2Cat->id,
            'name' => 'Ceremonial Oat Matcha',
            'sku' => 'ML-001',
            'base_price' => 32000,
            'track_stock' => false,
            'is_active' => true,
        ]);
    }
}
