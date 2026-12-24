<?php

namespace App\Livewire\Pages;

use App\Models\Category;
use App\Models\Ingredient;
use App\Models\Product;
use App\Models\ProductAddon;
use App\Models\ProductBranch;
use App\Models\ProductRecipe;
use App\Models\ProductVariant;
use App\Services\TenantContextService;
use Illuminate\Database\QueryException;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithFileUploads;

#[Layout('layouts::app')]
#[Title('Katalog & Resep — Raya POS')]
class CatalogManager extends Component
{
    use WithFileUploads;

    #[Url]
    public string $tab = 'products';

    // Category form
    public string $catName = '';

    // Product form
    public string $prodName = '';

    public string $prodSku = '';

    public ?int $prodCategoryId = null;

    public float|string|null $prodPrice = 0;

    public bool $prodEarnsPoint = true;

    public string $prodDesc = '';

    public bool $prodTrackStock = true;

    public $prodImage = null;

    // Edit product form
    public string $editProdName = '';

    public string $editProdSku = '';

    public ?int $editProdCategoryId = null;

    public float|string|null $editProdPrice = 0;

    public bool $editProdEarnsPoint = true;

    public string $editProdDesc = '';

    public bool $editProdTrackStock = true;

    public $editProdImage = null;

    // Selected product for details (variants, addons, branch pricing, recipes)
    public ?int $selectedProductId = null;

    public string $variantName = '';

    public float|string|null $variantPrice = 0;

    public string $addonGroup = 'Topping';

    public string $addonName = '';

    public float|string|null $addonPrice = 0;

    public ?float $branchOverridePrice = null;

    public bool $branchIsAvailable = true;

    public ?int $recipeVariantId = null;

    public ?int $recipeIngredientId = null;

    public float|string|null $recipeQty = 0;

    public function createCategory(TenantContextService $ctx): void
    {
        $tenantId = $ctx->tenantId();
        if (! $tenantId) {
            return;
        }
        $this->validate(['catName' => ['required', 'string', 'max:120']]);
        Category::query()->create(['tenant_id' => $tenantId, 'name' => $this->catName, 'is_active' => true]);
        $this->catName = '';
        session()->flash('status', 'Kategori baru berhasil ditambahkan.');
    }

    public function createProduct(TenantContextService $ctx): void
    {
        $tenantId = $ctx->tenantId();
        if (! $tenantId) {
            return;
        }
        $this->validate([
            'prodName' => ['required', 'string', 'max:160'],
            'prodSku' => ['required', 'string', 'max:60'],
            'prodCategoryId' => ['nullable', 'exists:categories,id'],
            'prodPrice' => ['required', 'numeric', 'min:0'],
            'prodImage' => ['nullable', 'image', 'max:2048'],
        ]);

        $sku = strtoupper(trim($this->prodSku));
        if (Product::query()->where('tenant_id', $tenantId)->where('sku', $sku)->exists()) {
            $this->dispatch('toast', icon: 'error', message: "Kode SKU {$sku} sudah digunakan. Gunakan SKU lain.");

            return;
        }

        $imagePath = null;
        if ($this->prodImage) {
            $disk = config('filesystems.default') === 's3' ? 's3' : 'public';
            $imagePath = $this->prodImage->store('products', $disk);
        }

        try {
            $product = Product::query()->create([
                'tenant_id' => $tenantId,
                'category_id' => $this->prodCategoryId,
                'name' => $this->prodName,
                'sku' => $sku,
                'image_path' => $imagePath,
                'description' => $this->prodDesc ?: null,
                'base_price' => $this->prodPrice,
                'earns_loyalty_point' => $this->prodEarnsPoint,
                'track_stock' => $this->prodTrackStock,
                'is_active' => true,
            ]);
        } catch (QueryException $e) {
            $this->dispatch('toast', icon: 'error', message: 'Data duplikat atau tidak valid: '.$e->getMessage());

            return;
        }

        $this->selectedProductId = $product->id;
        $this->prodName = '';
        $this->prodSku = '';
        $this->prodPrice = 0;
        $this->prodEarnsPoint = true;
        $this->prodDesc = '';
        $this->prodImage = null;
        $msg = 'Produk berhasil dibuat. Anda dapat menambahkan varian, addon, dan resep.';
        session()->flash('status', $msg);
        $this->dispatch('toast', icon: 'success', message: $msg);
    }

    public function selectProduct(int $productId, TenantContextService $ctx): void
    {
        $this->selectedProductId = $productId;
        $product = Product::query()->where('tenant_id', $ctx->tenantId())->findOrFail($productId);
        $this->editProdName = $product->name;
        $this->editProdSku = $product->sku;
        $this->editProdCategoryId = $product->category_id;
        $this->editProdPrice = (float) $product->base_price;
        $this->editProdEarnsPoint = (bool) $product->earns_loyalty_point;
        $this->editProdDesc = $product->description ?? '';
        $this->editProdTrackStock = (bool) $product->track_stock;
        $this->editProdImage = null;

        $branchId = $ctx->branchId();
        if ($branchId) {
            $pb = ProductBranch::query()->where('product_id', $productId)->where('branch_id', $branchId)->first();
            $this->branchOverridePrice = $pb?->price !== null ? (float) $pb->price : null;
            $this->branchIsAvailable = $pb ? (bool) $pb->is_available : true;
        }
        $this->tab = 'detail';
    }

    public function updateProduct(TenantContextService $ctx): void
    {
        $product = Product::query()->where('tenant_id', $ctx->tenantId())->findOrFail($this->selectedProductId);
        $this->validate([
            'editProdName' => ['required', 'string', 'max:160'],
            'editProdSku' => ['required', 'string', 'max:60'],
            'editProdCategoryId' => ['nullable', 'exists:categories,id'],
            'editProdPrice' => ['required', 'numeric', 'min:0'],
            'editProdImage' => ['nullable', 'image', 'max:2048'],
        ]);

        $imagePath = $product->image_path;
        if ($this->editProdImage) {
            $disk = config('filesystems.default') === 's3' ? 's3' : 'public';
            $imagePath = $this->editProdImage->store('products', $disk);
        }

        $product->update([
            'category_id' => $this->editProdCategoryId,
            'name' => $this->editProdName,
            'sku' => strtoupper($this->editProdSku),
            'image_path' => $imagePath,
            'description' => $this->editProdDesc ?: null,
            'base_price' => $this->editProdPrice,
            'earns_loyalty_point' => $this->editProdEarnsPoint,
            'track_stock' => $this->editProdTrackStock,
        ]);

        $this->editProdImage = null;
        $msg = 'Data produk berhasil diperbarui.';
        session()->flash('status', $msg);
        $this->dispatch('toast', icon: 'success', message: $msg);
    }

    public function toggleProductActive(int $productId, TenantContextService $ctx): void
    {
        $product = Product::query()->where('tenant_id', $ctx->tenantId())->findOrFail($productId);
        $product->update(['is_active' => ! $product->is_active]);

        $msg = $product->is_active ? "Produk {$product->name} diaktifkan." : "Produk {$product->name} dinonaktifkan.";
        session()->flash('status', $msg);
        $this->dispatch('toast', icon: 'success', message: $msg);
    }

    public function deleteProduct(int $productId, TenantContextService $ctx): void
    {
        $product = Product::query()->where('tenant_id', $ctx->tenantId())->findOrFail($productId);

        try {
            $product->delete();
            $msg = 'Produk berhasil dihapus.';
            if ($this->selectedProductId === $productId) {
                $this->selectedProductId = null;
                $this->tab = 'products';
            }
            session()->flash('status', $msg);
            $this->dispatch('toast', icon: 'success', message: $msg);
        } catch (\Throwable $e) {
            $msg = 'Produk sudah terikat transaksi. Gunakan tombol Nonaktifkan.';
            $this->dispatch('toast', icon: 'error', message: $msg);
        }
    }

    public function deleteCategory(int $categoryId, TenantContextService $ctx): void
    {
        $category = Category::query()->where('tenant_id', $ctx->tenantId())->findOrFail($categoryId);
        if ($category->products()->exists()) {
            $this->dispatch('toast', icon: 'error', message: 'Kategori tidak dapat dihapus karena masih memiliki produk.');

            return;
        }
        $category->delete();
        $msg = 'Kategori berhasil dihapus.';
        session()->flash('status', $msg);
        $this->dispatch('toast', icon: 'success', message: $msg);
    }

    public function addVariant(TenantContextService $ctx): void
    {
        $product = Product::query()->where('tenant_id', $ctx->tenantId())->findOrFail($this->selectedProductId);
        $this->validate(['variantName' => ['required', 'string', 'max:80'], 'variantPrice' => ['required', 'numeric', 'min:0']]);
        ProductVariant::query()->create(['product_id' => $product->id, 'name' => $this->variantName, 'price' => $this->variantPrice]);
        $this->variantName = '';
        $this->variantPrice = 0;
    }

    public function addAddon(TenantContextService $ctx): void
    {
        $product = Product::query()->where('tenant_id', $ctx->tenantId())->findOrFail($this->selectedProductId);
        $this->validate([
            'addonGroup' => ['required', 'string', 'max:80'],
            'addonName' => ['required', 'string', 'max:80'],
            'addonPrice' => ['required', 'numeric', 'min:0'],
        ]);
        ProductAddon::query()->create([
            'product_id' => $product->id,
            'group_name' => $this->addonGroup,
            'name' => $this->addonName,
            'additional_price' => $this->addonPrice,
            'is_active' => true,
        ]);
        $this->addonName = '';
        $this->addonPrice = 0;
    }

    public function saveBranchPricing(TenantContextService $ctx): void
    {
        $branchId = $ctx->branchId();
        $product = Product::query()->where('tenant_id', $ctx->tenantId())->findOrFail($this->selectedProductId);
        if (! $branchId) {
            return;
        }
        ProductBranch::query()->updateOrCreate(
            ['product_id' => $product->id, 'branch_id' => $branchId],
            ['price' => $this->branchOverridePrice !== null && $this->branchOverridePrice !== '' ? $this->branchOverridePrice : null, 'is_available' => $this->branchIsAvailable]
        );
        session()->flash('status', 'Harga & ketersediaan cabang diperbarui.');
    }

    public function addRecipe(TenantContextService $ctx): void
    {
        $tenantId = $ctx->tenantId();
        $product = Product::query()->where('tenant_id', $tenantId)->findOrFail($this->selectedProductId);
        $this->validate([
            'recipeIngredientId' => ['required', 'exists:ingredients,id'],
            'recipeQty' => ['required', 'numeric', 'gt:0'],
        ]);
        Ingredient::query()->where('tenant_id', $tenantId)->findOrFail($this->recipeIngredientId);

        ProductRecipe::query()->create([
            'product_id' => $product->id,
            'variant_id' => $this->recipeVariantId ?: null,
            'ingredient_id' => $this->recipeIngredientId,
            'quantity' => $this->recipeQty,
        ]);
        $this->recipeQty = 0;
    }

    public function deleteRecipe(int $recipeId, TenantContextService $ctx): void
    {
        $recipe = ProductRecipe::query()->with('product')->findOrFail($recipeId);
        if ($recipe->product->tenant_id === $ctx->tenantId()) {
            $recipe->delete();
        }
    }

    public function deleteVariant(int $variantId, TenantContextService $ctx): void
    {
        if (! $ctx->hasPermission('catalog.manage')) {
            return;
        }

        ProductVariant::query()
            ->whereHas('product', fn ($q) => $q->where('tenant_id', $ctx->tenantId()))
            ->findOrFail($variantId)
            ->delete();

        $this->dispatch('toast', icon: 'success', message: 'Varian berhasil dihapus.');
    }

    public function deleteAddon(int $addonId, TenantContextService $ctx): void
    {
        if (! $ctx->hasPermission('catalog.manage')) {
            return;
        }

        ProductAddon::query()
            ->whereHas('product', fn ($q) => $q->where('tenant_id', $ctx->tenantId()))
            ->findOrFail($addonId)
            ->delete();

        $this->dispatch('toast', icon: 'success', message: 'Addon berhasil dihapus.');
    }

    public function render(TenantContextService $ctx)
    {
        $tenantId = $ctx->tenantId();
        $branch = $ctx->branch();

        $categories = Category::query()->where('tenant_id', $tenantId)->withCount('products')->orderBy('name')->get();
        $products = Product::query()->with(['category', 'variants', 'addons', 'recipes', 'productBranches'])->where('tenant_id', $tenantId)->orderBy('name')->get();
        $ingredients = Ingredient::query()->where('tenant_id', $tenantId)->orderBy('name')->get();

        $selectedProduct = $this->selectedProductId
            ? Product::query()->with(['variants', 'addons', 'recipes.ingredient', 'recipes.variant', 'productBranches'])->where('tenant_id', $tenantId)->find($this->selectedProductId)
            : null;

        return view('livewire.pages.catalog-manager', [
            'branch' => $branch,
            'categories' => $categories,
            'products' => $products,
            'ingredients' => $ingredients,
            'selectedProduct' => $selectedProduct,
        ]);
    }
}
