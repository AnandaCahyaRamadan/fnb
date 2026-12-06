<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['branch_id', 'ingredient_id', 'quantity', 'minimum_stock', 'average_cost'])]
class Stock extends Model
{
    protected function casts(): array
    {
        return [
            'quantity' => 'decimal:4',
            'minimum_stock' => 'decimal:4',
            'average_cost' => 'decimal:4',
        ];
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    public function ingredient(): BelongsTo
    {
        return $this->belongsTo(Ingredient::class);
    }

    public function isLow(): bool
    {
        return (float) $this->quantity <= (float) $this->minimum_stock;
    }
}
