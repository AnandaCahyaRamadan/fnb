<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Storage;

#[Fillable(['tenant_id', 'category_id', 'name', 'sku', 'image_key', 'image_path', 'description', 'base_price', 'track_stock', 'is_active', 'earns_loyalty_point'])]
class Product extends Model
{
    protected function casts(): array
    {
        return [
            'base_price' => 'decimal:2',
            'track_stock' => 'boolean',
            'is_active' => 'boolean',
            'earns_loyalty_point' => 'boolean',
        ];
    }

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }

    public function imageUrl(): ?string
    {
        if (! $this->image_path) {
            return null;
        }

        $disk = config('filesystems.default') === 's3' ? 's3' : 'public';

        return Storage::disk($disk)->url($this->image_path);
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function variants(): HasMany
    {
        return $this->hasMany(ProductVariant::class);
    }

    public function productBranches(): HasMany
    {
        return $this->hasMany(ProductBranch::class);
    }

    public function addons(): HasMany
    {
        return $this->hasMany(ProductAddon::class);
    }

    public function recipes(): HasMany
    {
        return $this->hasMany(ProductRecipe::class);
    }

    public function priceForBranch(?int $branchId): float
    {
        if ($branchId !== null) {
            $branchPricing = $this->productBranches->firstWhere('branch_id', $branchId);
            if ($branchPricing !== null && $branchPricing->price !== null) {
                return (float) $branchPricing->price;
            }
        }

        return (float) $this->base_price;
    }

    public function isAvailableAtBranch(int $branchId): bool
    {
        if (! $this->is_active) {
            return false;
        }

        $branchRecord = $this->productBranches->firstWhere('branch_id', $branchId);
        if ($branchRecord !== null) {
            return (bool) $branchRecord->is_available;
        }

        return true;
    }
}
