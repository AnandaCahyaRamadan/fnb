<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['tenant_id', 'branch_id', 'name', 'type', 'target_amount', 'starts_at', 'ends_at', 'is_active'])]
class LoyaltyProgram extends Model
{
    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'starts_at' => 'date',
            'ends_at' => 'date',
        ];
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    public function appliesToBranch(?int $branchId): bool
    {
        return $this->branch_id === null || $this->branch_id === $branchId;
    }

    public function isCurrentlyRunning(): bool
    {
        if (! $this->is_active) {
            return false;
        }

        $today = now()->toDateString();
        if ($this->starts_at && $today < $this->starts_at->toDateString()) {
            return false;
        }
        if ($this->ends_at && $today > $this->ends_at->toDateString()) {
            return false;
        }

        return true;
    }

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }

    public function rewards(): HasMany
    {
        return $this->hasMany(Reward::class, 'program_id');
    }

    public function transactions(): HasMany
    {
        return $this->hasMany(LoyaltyTransaction::class, 'program_id');
    }
}
